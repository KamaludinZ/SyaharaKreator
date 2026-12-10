<?php

namespace App\Jobs;

use App\Models\AiGeneration;
use App\Modules\AI\AiStudio;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class RunAiGeneration implements ShouldQueue
{
    use Queueable;

    /** Percobaan ulang ditangani di dalam provider; job cukup sekali jalan. */
    public int $tries = 1;

    public int $timeout;

    public function __construct(public string $generationId)
    {
        $this->timeout = (int) config('ai.timeout_seconds') * ((int) config('ai.max_retries') + 1) + 60;
    }

    public function handle(AiStudio $studio): void
    {
        $generation = AiGeneration::find($this->generationId);

        if ($generation) {
            $studio->run($generation);
        }
    }

    /** Dipanggil bila job mati (mis. timeout worker): tandai gagal agar tidak "menggantung". */
    public function failed(?Throwable $e): void
    {
        if ($generation = AiGeneration::find($this->generationId)) {
            app(AiStudio::class)->markFailed($generation, 'Proses dihentikan: '.($e?->getMessage() ?: 'waktu habis'));
        }
    }
}
