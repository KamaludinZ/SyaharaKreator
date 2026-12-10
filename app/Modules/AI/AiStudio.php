<?php

namespace App\Modules\AI;

use App\Enums\ArticleStatus;
use App\Enums\ArticleType;
use App\Enums\GenerationStatus;
use App\Jobs\RunAiGeneration;
use App\Models\ActivityLog;
use App\Models\AiGeneration;
use App\Models\AiJob;
use App\Models\AiModel;
use App\Models\AiPrompt;
use App\Models\AiProvider as AiProviderRecord;
use App\Models\AiUsageLog;
use App\Models\Article;
use App\Models\User;
use App\Modules\Content\ArticleWorkflow;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Alur AI Creator Studio:
 * 1. start(): cek batas pemakaian & anggaran, catat permintaan, masukkan ke antrean.
 * 2. run(): (di worker) panggil provider, catat token & biaya, simpan hasil.
 *
 * Prinsip: AI TIDAK PERNAH menerbitkan apa pun. Article Writer hanya membuat
 * artikel baru berstatus draf; kegagalan AI tidak menyentuh draf yang sudah ada.
 */
class AiStudio
{
    public function __construct(
        private AiProviderFactory $providers,
        private PromptBuilder $prompts,
        private AiBudget $budget,
        private ArticleWorkflow $workflow,
    ) {}

    public function start(User $user, AiTask $task, string $providerKey, array $input): AiGeneration
    {
        if (! array_key_exists($providerKey, AiProviderFactory::available())) {
            throw ValidationException::withMessages(['provider' => 'Provider AI tidak dikenal.']);
        }
        if (! AiProviderFactory::isConfigured($providerKey)) {
            throw ValidationException::withMessages(['provider' => 'API key provider ini belum diisi di server (.env).']);
        }

        $limiterKey = 'ai-studio:'.$user->id;
        if (RateLimiter::tooManyAttempts($limiterKey, (int) config('ai.per_user_hourly_limit'))) {
            throw ValidationException::withMessages([
                'provider' => 'Batas permintaan AI per jam tercapai. Coba lagi dalam '.ceil(RateLimiter::availableIn($limiterKey) / 60).' menit.',
            ]);
        }

        $userPrompt = $this->prompts->build($task, $input);
        $estimate = $this->budget->estimateIdr($providerKey, mb_strlen($task->systemPrompt().$userPrompt), $task->maxOutputTokens());

        // Data acuan dibuat di luar transaksi (aman bila dua permintaan pertama datang bersamaan).
        $providerRecord = $this->providerRecord($providerKey);
        $modelRecord = $this->modelRecord($providerRecord, $providerKey);
        $promptRecord = $this->promptRecord($task);

        $generation = DB::transaction(function () use ($user, $task, $input, $estimate, $limiterKey, $providerRecord, $modelRecord, $promptRecord) {
            // Kunci semua baris provider agar dua permintaan bersamaan tidak sama-sama lolos cek anggaran.
            AiProviderRecord::lockForUpdate()->get();

            if (! $this->budget->canAfford($estimate)) {
                throw ValidationException::withMessages([
                    'provider' => 'Anggaran AI bulan ini tidak cukup (sisa Rp'.number_format($this->budget->remainingIdr(), 0, ',', '.')
                        .', perkiraan maksimum permintaan ini Rp'.number_format($estimate, 0, ',', '.').'). Naikkan AI_MONTHLY_BUDGET_IDR bila perlu.',
                ]);
            }

            RateLimiter::hit($limiterKey, 3600);

            $generation = AiGeneration::create([
                'user_id' => $user->id,
                'task_type' => $task,
                'provider_id' => $providerRecord->id,
                'model_id' => $modelRecord->id,
                'prompt_id' => $promptRecord->id,
                'input' => $input,
                'status' => GenerationStatus::Queued,
                'estimated_cost_idr' => $estimate,
            ]);
            AiJob::create(['generation_id' => $generation->id, 'job_status' => 'queued']);
            ActivityLog::create(['user_id' => $user->id, 'action' => 'ai.requested', 'entity_type' => 'AiGeneration', 'entity_id' => $generation->id]);

            return $generation;
        }, attempts: 3);

        RunAiGeneration::dispatch($generation->id);

        return $generation;
    }

    public function run(AiGeneration $generation): void
    {
        // Ambil alih secara atomik: hanya satu worker yang boleh memproses.
        $claimed = AiGeneration::whereKey($generation->id)
            ->where('status', GenerationStatus::Queued)
            ->update(['status' => GenerationStatus::Running, 'started_at' => now()]);

        if (! $claimed) {
            return;
        }

        $generation->refresh()->load(['provider', 'model', 'prompt']);
        $this->job($generation, 'running');

        $task = $generation->task_type;

        try {
            $provider = $this->providers->make($generation->provider->key);
            $response = $provider->generate(new AiRequest(
                system: $generation->prompt->template,
                prompt: $this->prompts->build($task, $generation->input),
                maxOutputTokens: $task->maxOutputTokens(),
            ));
        } catch (Throwable $e) {
            $this->markFailed($generation, $e instanceof AiProviderException ? $e->getMessage() : 'Kesalahan tak terduga: '.class_basename($e));
            Log::warning('AI generation failed', ['generation' => $generation->id, 'error' => $e->getMessage()]);

            return;
        }

        $this->logUsage($generation, $response);

        if ($response->refused) {
            $generation->update([
                'status' => GenerationStatus::Refused,
                'output' => $response->text ?: null,
                'stop_reason' => $response->stopReason,
                'error_message' => 'AI menolak permintaan ini. Ubah isi permintaan lalu coba lagi.',
                'finished_at' => now(),
            ]);
            $this->job($generation, 'refused');

            return;
        }

        if ($response->text === '') {
            $this->markFailed($generation, 'AI tidak mengembalikan teks.', $response->stopReason);

            return;
        }

        try {
            DB::transaction(function () use ($generation, $response, $task) {
                $articleId = $task === AiTask::Article ? $this->createDraft($generation, $response)->id : null;

                $generation->update([
                    'status' => GenerationStatus::Succeeded,
                    'output' => $response->text,
                    'stop_reason' => $response->stopReason,
                    'error_message' => $response->truncated ? 'Jawaban terpotong karena batas panjang. Periksa bagian akhir.' : null,
                    'article_id' => $articleId,
                    'finished_at' => now(),
                ]);
            });
        } catch (Throwable $e) {
            // Hasil AI tetap disimpan agar tidak hilang walau draf gagal dibuat.
            $generation->update(['output' => $response->text]);
            $this->markFailed($generation, 'Hasil AI tersimpan, tetapi draf artikel gagal dibuat: '.$e->getMessage(), $response->stopReason);

            return;
        }

        $this->job($generation, 'succeeded');
    }

    public function markFailed(AiGeneration $generation, string $message, ?string $stopReason = null): void
    {
        $updated = AiGeneration::whereKey($generation->id)
            ->whereIn('status', [GenerationStatus::Queued, GenerationStatus::Running])
            ->update([
                'status' => GenerationStatus::Failed,
                'error_message' => Str::limit($message, 1000),
                'stop_reason' => $stopReason,
                'finished_at' => now(),
            ]);

        if ($updated) {
            $this->job($generation, 'failed', $message);
        }
    }

    private function createDraft(AiGeneration $generation, AiResponse $response): Article
    {
        $input = $generation->input;
        $title = Str::limit(trim($input['title']), 200, '');
        $base = Str::slug($title) ?: 'draf-ai';
        $slug = Str::limit($base, 190, '');
        while (Article::where('slug', $slug)->exists()) {
            $slug = Str::limit($base, 190, '').'-'.Str::lower(Str::random(5));
        }

        $body = $response->text;
        if ($response->truncated) {
            $body = "> ⚠️ Draf AI ini terpotong karena batas panjang. Lengkapi bagian akhirnya.\n\n".$body;
        }

        $article = Article::create([
            'author_id' => $generation->user_id,
            'type' => ArticleType::tryFrom($input['article_type'] ?? '') ?? ArticleType::Guide,
            'title' => $title,
            'slug' => $slug,
            'body' => $body,
            'status' => ArticleStatus::Draft, // selalu draf — tidak pernah terbit otomatis
        ]);

        $keyword = trim(Str::before((string) ($input['keywords'] ?? ''), ','));
        if ($keyword !== '') {
            $article->seo()->updateOrCreate([], ['focus_keyword' => Str::limit($keyword, 100, '')]);
        }

        $this->workflow->snapshot($article, $generation->user);
        ActivityLog::create([
            'user_id' => $generation->user_id, 'action' => 'article.created_by_ai',
            'entity_type' => 'Article', 'entity_id' => $article->id,
        ]);

        return $article;
    }

    private function logUsage(AiGeneration $generation, AiResponse $response): void
    {
        $cost = AiBudget::cost(
            (float) $generation->model->input_price_per_mtok,
            (float) $generation->model->output_price_per_mtok,
            $response->inputTokens,
            $response->outputTokens,
        );

        AiUsageLog::create([
            'generation_id' => $generation->id,
            'provider_id' => $generation->provider_id,
            'model_id' => $generation->model_id,
            'input_tokens' => $response->inputTokens,
            'output_tokens' => $response->outputTokens,
            'cost_usd' => $cost['usd'],
            'cost_idr' => $cost['idr'],
        ]);
    }

    private function job(AiGeneration $generation, string $status, ?string $error = null): void
    {
        AiJob::where('generation_id', $generation->id)->update([
            'job_status' => $status,
            'error_message' => $error ? Str::limit($error, 1000) : null,
        ]);
    }

    private function providerRecord(string $key): AiProviderRecord
    {
        return AiProviderRecord::firstOrCreate(['key' => $key], ['name' => config("ai.providers.{$key}.name"), 'status' => 'active']);
    }

    /** Model & harga disalin dari config agar biaya lama tetap tercatat walau harga berubah. */
    private function modelRecord(AiProviderRecord $provider, string $key): AiModel
    {
        $cfg = config("ai.providers.{$key}");

        $model = AiModel::firstOrNew(['provider_id' => $provider->id, 'model_name' => $cfg['model']]);
        $model->fill([
            'input_price_per_mtok' => $cfg['input_price_per_mtok'],
            'output_price_per_mtok' => $cfg['output_price_per_mtok'],
            'capabilities' => ['text'],
        ])->save();

        return $model;
    }

    /** Versi prompt naik otomatis setiap kali teks instruksi berubah. */
    private function promptRecord(AiTask $task): AiPrompt
    {
        $template = $task->systemPrompt();
        $latest = AiPrompt::where('name', $task->value)->orderByDesc('version')->first();

        if ($latest && $latest->template === $template) {
            return $latest;
        }

        return AiPrompt::create([
            'name' => $task->value,
            'version' => ($latest?->version ?? 0) + 1,
            'template' => $template,
        ]);
    }
}
