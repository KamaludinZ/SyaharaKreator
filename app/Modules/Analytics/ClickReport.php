<?php

namespace App\Modules\Analytics;

use App\Models\AffiliateClick;
use App\Models\ClickDailyStat;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Menghitung klik affiliate per hari (WIB) untuk rentang tertentu.
 * Hari yang sudah direkap memakai tabel click_daily_stats; hari yang belum
 * direkap (mis. hari ini) dihitung langsung dari data klik mentah — dijumlahkan
 * di database (GROUP BY), jadi tetap cepat walau kliknya ratusan ribu.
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

        // Hari yang sudah direkap.
        $covered = [];
        $statsBase = ClickDailyStat::where('date', '>=', $start->toDateString());
        foreach ((clone $statsBase)->groupBy('date')->toBase()->get(['date', DB::raw('sum(clicks) as total')]) as $row) {
            $date = substr((string) $row->date, 0, 10);
            if (array_key_exists($date, $this->daily)) {
                $covered[] = $date;
                $this->daily[$date] += (int) $row->total;
            }
        }
        if ($covered !== []) {
            foreach ((clone $statsBase)->whereIn('date', $covered)->groupBy('link_id')->toBase()->get(['link_id', DB::raw('sum(clicks) as total')]) as $row) {
                $this->perLink[$row->link_id] = (int) $row->total;
            }
        }

        $uncovered = array_values(array_diff(array_keys($this->daily), $covered));
        if ($uncovered === []) {
            return;
        }

        // Hari yang belum direkap: dijumlahkan langsung dari klik mentah di database.
        $from = Carbon::parse($uncovered[0], $tz)->startOfDay()->utc();
        $localDate = self::localDateExpression('clicked_at', $today->getOffset());
        $raw = AffiliateClick::where('clicked_at', '>=', $from)
            ->when($covered !== [], fn ($q) => $q->whereNotIn(DB::raw($localDate), $covered));

        foreach ((clone $raw)->groupBy(DB::raw($localDate))->toBase()->get([DB::raw("{$localDate} as local_date"), DB::raw('count(*) as total')]) as $row) {
            $date = substr((string) $row->local_date, 0, 10);
            if (array_key_exists($date, $this->daily)) {
                $this->daily[$date] += (int) $row->total;
            }
        }
        foreach ((clone $raw)->groupBy('affiliate_link_id')->toBase()->get(['affiliate_link_id', DB::raw('count(*) as total')]) as $row) {
            $this->perLink[$row->affiliate_link_id] = ($this->perLink[$row->affiliate_link_id] ?? 0) + (int) $row->total;
        }
    }

    /**
     * Ekspresi SQL tanggal lokal dari kolom waktu UTC. Offset tetap (WIB tidak memakai DST).
     * Nilai offset berasal dari kode, bukan dari input pengguna.
     */
    public static function localDateExpression(string $column, int $offsetSeconds): string
    {
        $offset = (int) $offsetSeconds;

        return match (DB::connection()->getDriverName()) {
            'pgsql' => "cast({$column} + interval '{$offset} seconds' as date)",
            'mysql', 'mariadb' => "date(date_add({$column}, interval {$offset} second))",
            default => "date({$column}, '".($offset >= 0 ? '+' : '')."{$offset} seconds')",
        };
    }

    public function total(): int
    {
        return array_sum($this->daily);
    }
}
