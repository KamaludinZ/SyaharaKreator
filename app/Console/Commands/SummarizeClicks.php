<?php

namespace App\Console\Commands;

use App\Models\AffiliateClick;
use App\Models\ClickDailyStat;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Merekap klik mentah menjadi statistik harian (per hari WIB), lalu menghapus
 * klik mentah yang lebih tua dari batas simpan agar data pengunjung tidak menumpuk.
 */
class SummarizeClicks extends Command
{
    protected $signature = 'syahara:rekap-klik {--days=3 : Jumlah hari terakhir yang direkap ulang} {--keep=90 : Simpan klik mentah selama N hari}';

    protected $description = 'Rekap klik affiliate harian dan bersihkan klik mentah lama';

    public function handle(): int
    {
        $tz = config('syahara.timezone');
        $days = max(1, (int) $this->option('days'));

        for ($i = $days - 1; $i >= 0; $i--) {
            $day = now($tz)->subDays($i)->startOfDay();
            $from = $day->copy()->utc();
            $to = $day->copy()->endOfDay()->utc();

            $counts = AffiliateClick::query()
                ->whereBetween('clicked_at', [$from, $to])
                ->select('affiliate_link_id', DB::raw('count(*) as total'))
                ->groupBy('affiliate_link_id')
                ->pluck('total', 'affiliate_link_id');

            foreach ($counts as $linkId => $total) {
                ClickDailyStat::updateOrCreate(
                    ['date' => $day->toDateString(), 'link_id' => $linkId],
                    ['clicks' => (int) $total]
                );
            }
        }

        $keep = max(7, (int) $this->option('keep'));
        $deleted = AffiliateClick::where('clicked_at', '<', Carbon::now()->subDays($keep))->delete();

        $this->info("Rekap {$days} hari selesai. {$deleted} klik mentah lama dihapus.");

        return self::SUCCESS;
    }
}
