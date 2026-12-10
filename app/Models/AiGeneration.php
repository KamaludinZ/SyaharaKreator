<?php

namespace App\Models;

use App\Enums\GenerationStatus;
use App\Modules\AI\AiTask;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class AiGeneration extends Model
{
    use HasUlids;

    protected $fillable = [
        'user_id', 'task_type', 'provider_id', 'model_id', 'prompt_id', 'input', 'output',
        'status', 'stop_reason', 'estimated_cost_idr', 'article_id', 'error_message', 'started_at', 'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'task_type' => AiTask::class,
            'status' => GenerationStatus::class,
            'input' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(AiProvider::class);
    }

    public function model(): BelongsTo
    {
        return $this->belongsTo(AiModel::class, 'model_id');
    }

    public function prompt(): BelongsTo
    {
        return $this->belongsTo(AiPrompt::class);
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    public function usage(): HasMany
    {
        return $this->hasMany(AiUsageLog::class, 'generation_id');
    }

    public function jobs(): HasMany
    {
        return $this->hasMany(AiJob::class, 'generation_id');
    }

    /** Hasil AI (Markdown) dirender aman: HTML mentah dibuang, link berbahaya diblokir. */
    public function outputHtml(): string
    {
        return Str::markdown((string) $this->output, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 20,
        ]);
    }
}
