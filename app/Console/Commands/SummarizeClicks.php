<?php

namespace App\Console\Commands;

use App\Models\AffiliateClick;
use App\Models\ClickDailyStat;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Merekap klik mentah menjadi statistik harian (per hari WIB), lalu menghapus
 * klik mentah yang lebih tua dari batas simpan agar data pengunjung tidak menumpuk.
 *
 * Rekap selalu dimulai dari hari terakhir yang sudah direkap (dikurangi 1 hari),
 * jadi hari-hari saat scheduler mati tetap ikut terekap ketika berjalan lagi.
 * Klik mentah hanya dihapus untuk hari yang sudah selesai direkap.
 */
class SummarizeClicks extends Command
{
    protected $signature = 'syahara:rekap-klik {--keep=90 : Simpan klik mentah selama N hari}';

    protected $description = 'Rekap klik affiliate harian dan bersihkan klik mentah lama';

    public function handle(): int
    {
        $tz = config('syahara.timezone');
        $today = now($tz)->startOfDay();

        $lastSummarized = ClickDailyStat::max('date');
        $start = $lastSummarized
            ? Carbon::parse($lastSummarized, $tz)->subDay()->startOfDay()
            : $this->firstClickDay($tz) ?? $today->copy();
        $start = $start->min($today->copy()->subDay());

        $days = 0;
        for ($day = $start->copy(); $day->lte($today); $day->addDay()) {
            $this->summarizeDay($day);
            $days++;
        }

        // Hanya hapus klik dari hari-hari penuh (batas hari WIB) yang sudah direkap.
        $keep = max(7, (int) $this->option('keep'));
        $cutoff = $today->copy()->subDays($keep)->utc();
        $deleted = AffiliateClick::where('clicked_at', '<', $cutoff)->delete();

        $this->info("Rekap {$days} hari selesai. {$deleted} klik mentah lama dihapus.");

        return self::SUCCESS;
    }

    private function summarizeDay(Carbon $day): void
    {
        $counts = AffiliateClick::query()
            ->whereBetween('clicked_at', [$day->copy()->utc(), $day->copy()->endOfDay()->utc()])
            ->select('affiliate_link_id', DB::raw('count(*) as total'))
            ->groupBy('affiliate_link_id')
            ->pluck('total', 'affiliate_link_id');

        // Disimpan per 1.000 baris sekaligus (upsert), bukan satu per satu, agar cepat walau link ribuan.
        $now = now();
        $rows = $counts->map(fn ($total, $linkId) => [
            'id' => (string) Str::ulid(),
            'date' => $day->toDateString(),
            'link_id' => $linkId,
            'clicks' => (int) $total,
            'created_at' => $now,
            'updated_at' => $now,
        ])->values();

        foreach ($rows->chunk(1000) as $chunk) {
            ClickDailyStat::upsert($chunk->all(), ['date', 'link_id'], ['clicks', 'updated_at']);
        }
    }

    private function firstClickDay(string $tz): ?Carbon
    {
        $first = AffiliateClick::min('clicked_at');

        return $first ? Carbon::parse($first, 'UTC')->timezone($tz)->startOfDay() : null;
    }
}
