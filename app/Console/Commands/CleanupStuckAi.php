<?php

namespace App\Console\Commands;

use App\Enums\GenerationStatus;
use App\Models\AiGeneration;
use App\Modules\AI\AiStudio;
use Illuminate\Console\Command;

/** Tandai permintaan AI yang "menggantung" (worker mati/antrean macet) sebagai gagal, agar anggaran tidak tertahan. */
class CleanupStuckAi extends Command
{
    protected $signature = 'syahara:ai-bersihkan {--menit=30 : Batas waktu (menit) sebuah permintaan boleh menunggu}';

    protected $description = 'Tandai permintaan AI yang macet sebagai gagal';

    public function handle(AiStudio $studio): int
    {
        $minutes = max(20, (int) $this->option('menit'));
        $stuck = AiGeneration::whereIn('status', [GenerationStatus::Queued, GenerationStatus::Running])
            ->where('created_at', '<', now()->subMinutes($minutes))
            ->get();

        foreach ($stuck as $generation) {
            $studio->markFailed($generation, "Tidak selesai dalam {$minutes} menit. Pastikan worker antrean berjalan, lalu kirim ulang.");
        }

        $this->info($stuck->count().' permintaan AI macet ditandai gagal.');

        return self::SUCCESS;
    }
}
