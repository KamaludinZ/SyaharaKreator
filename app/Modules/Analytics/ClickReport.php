<?php

namespace App\Modules\Analytics;

use App\Models\AffiliateClick;
use App\Models\ClickDailyStat;
use Illuminate\Support\Carbon;

/**
 * Menghitung klik affiliate per hari (WIB) untuk rentang tertentu.
 * Hari yang sudah direkap memakai tabel click_daily_stats; hari yang belum
 * direkap (mis. hari ini) dihitung langsung dari data klik mentah.
 */
class ClickReport
{
    /** @var array<string, int> tanggal => jumlah klik */
    public array $daily = [];

    /** @var array<string, int> link_id => jumlah klik */
    public array $perLink = [];

    public function __construct(int $days)
    {
        $tz = config('syahara.timezone');
        $today = Carbon::now($tz)->startOfDay();
        $start = $today->copy()->subDays($days - 1);

        for ($d = $start->copy(); $d->lte($today); $d->addDay()) {
            $this->daily[$d->toDateString()] = 0;
        }

        $stats = ClickDailyStat::where('date', '>=', $start->toDateString())->get(['date', 'link_id', 'clicks']);
        $covered = [];
        foreach ($stats as $row) {
            $date = substr((string) $row->date, 0, 10);
            if (! array_key_exists($date, $this->daily)) {
                continue;
            }
            $covered[$date] = true;
            $this->add($date, $row->link_id, (int) $row->clicks);
        }

        $uncovered = array_keys(array_diff_key($this->daily, $covered));
        if ($uncovered === []) {
            return;
        }

        $from = Carbon::parse($uncovered[0], $tz)->startOfDay()->utc();
        AffiliateClick::where('clicked_at', '>=', $from)
            ->select(['affiliate_link_id', 'clicked_at'])
            ->orderBy('id')
            ->chunk(2000, function ($clicks) use ($tz, $covered) {
                foreach ($clicks as $click) {
                    $date = $click->clicked_at->copy()->timezone($tz)->toDateString();
                    if (array_key_exists($date, $this->daily) && ! isset($covered[$date])) {
                        $this->add($date, $click->affiliate_link_id, 1);
                    }
                }
            });
    }

    private function add(string $date, string $linkId, int $count): void
    {
        $this->daily[$date] += $count;
        $this->perLink[$linkId] = ($this->perLink[$linkId] ?? 0) + $count;
    }

    public function total(): int
    {
        return array_sum($this->daily);
    }
}
