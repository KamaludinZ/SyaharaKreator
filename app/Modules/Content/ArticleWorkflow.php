<?php

namespace App\Modules\Content;

use App\Enums\ArticleStatus;
use App\Models\ActivityLog;
use App\Models\Article;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Semua perubahan status artikel lewat kelas ini, supaya aturannya ada di satu tempat:
 * - Artikel tidak pernah terbit otomatis; harus disetujui owner/admin.
 * - Setiap perubahan judul/isi disimpan sebagai versi baru.
 */
class ArticleWorkflow
{
    /** Simpan versi baru bila judul atau isi berubah sejak versi terakhir. */
    public function snapshot(Article $article, ?User $by): void
    {
        $latest = $article->versions()->first();

        if ($latest && $latest->title === $article->title && $latest->body === $article->body) {
            return;
        }

        DB::transaction(function () use ($article, $by) {
            $next = (int) $article->versions()->max('version') + 1;
            $article->versions()->create([
                'version' => $next,
                'title' => $article->title,
                'body' => $article->body,
                'created_by' => $by?->id,
            ]);
            $article->forceFill(['version' => $next])->saveQuietly();
        });
    }

    public function submitForReview(Article $article): void
    {
        Gate::authorize('manage-content');

        if ($article->status !== ArticleStatus::Draft) {
            throw ValidationException::withMessages(['status' => 'Hanya draf yang bisa diajukan untuk review.']);
        }

        $this->requireContent($article);
        $article->update(['status' => ArticleStatus::Review]);
        ActivityLog::record('article.submitted', $article);
    }

    public function publish(Article $article, User $approver, ?CarbonInterface $at = null): void
    {
        Gate::forUser($approver)->authorize('publish-articles');

        if (! in_array($article->status, [ArticleStatus::Draft, ArticleStatus::Review], true)) {
            throw ValidationException::withMessages(['status' => 'Artikel ini tidak dalam status draf/review.']);
        }

        $this->requireContent($article);

        $article->update([
            'status' => ArticleStatus::Published,
            'published_at' => $at ?? now(),
            'approved_by' => $approver->id,
        ]);
        ActivityLog::record($at?->isFuture() ? 'article.scheduled' : 'article.published', $article);
    }

    public function unpublish(Article $article): void
    {
        Gate::authorize('publish-articles');
        $this->requireStatus($article, [ArticleStatus::Published]);
        $article->update(['status' => ArticleStatus::Draft, 'approved_by' => null]);
        ActivityLog::record('article.unpublished', $article);
    }

    public function archive(Article $article): void
    {
        Gate::authorize('publish-articles');
        $this->requireStatus($article, [ArticleStatus::Draft, ArticleStatus::Review, ArticleStatus::Published]);
        $article->update(['status' => ArticleStatus::Archived]);
        ActivityLog::record('article.archived', $article);
    }

    public function restoreToDraft(Article $article): void
    {
        Gate::authorize('publish-articles');
        $this->requireStatus($article, [ArticleStatus::Archived]);
        $article->update(['status' => ArticleStatus::Draft, 'approved_by' => null]);
        ActivityLog::record('article.restored', $article);
    }

    /** @param  array<int, ArticleStatus>  $allowed */
    private function requireStatus(Article $article, array $allowed): void
    {
        if (! in_array($article->status, $allowed, true)) {
            throw ValidationException::withMessages(['status' => 'Aksi ini tidak berlaku untuk artikel berstatus '.$article->status->label().'.']);
        }
    }

    private function requireContent(Article $article): void
    {
        if (blank($article->title) || mb_strlen(trim((string) $article->body)) < 50) {
            throw ValidationException::withMessages(['body' => 'Isi artikel masih terlalu pendek untuk diajukan/diterbitkan.']);
        }
    }
}
