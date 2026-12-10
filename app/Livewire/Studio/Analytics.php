<?php

namespace App\Livewire\Studio;

use App\Enums\ArticleStatus;
use App\Enums\ConversionStatus;
use App\Models\AffiliateConversion;
use App\Models\AffiliateLink;
use App\Models\AffiliateProgram;
use App\Models\AiGeneration;
use App\Models\AiUsageLog;
use App\Models\Article;
use App\Models\SiteSetting;
use App\Modules\Analytics\ClickReport;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.studio')]
#[Title('Analytics')]
class Analytics extends Component
{
    public const RANGES = [7, 30, 90];

    #[Url(as: 'hari')]
    public int $days = 30;

    public function boot(): void
    {
        Gate::authorize('manage-settings');
    }

    public function render()
    {
        if (! in_array($this->days, self::RANGES, true)) {
            $this->days = 30;
        }

        $tz = config('syahara.timezone');
        $startLocal = Carbon::now($tz)->startOfDay()->subDays($this->days - 1);
        $startUtc = $startLocal->copy()->utc();

        $clicks = new ClickReport($this->days);
        arsort($clicks->perLink);
        $topIds = array_slice(array_keys($clicks->perLink), 0, 10);
        $topLinks = AffiliateLink::with(['product', 'program'])->whereIn('id', $topIds)->get()
            ->sortByDesc(fn ($l) => $clicks->perLink[$l->id] ?? 0)->values();

        // Perbandingan antar program affiliate (multi-affiliate).
        $linkProgram = AffiliateLink::whereIn('id', array_keys($clicks->perLink))->toBase()->pluck('program_id', 'id');
        $programClicks = [];
        foreach ($clicks->perLink as $linkId => $n) {
            if ($pid = $linkProgram[$linkId] ?? null) {
                $programClicks[$pid] = ($programClicks[$pid] ?? 0) + $n;
            }
        }
        $programCommission = AffiliateConversion::where('reported_at', '>=', $startLocal->toDateString())
            ->groupBy('program_id', 'status')->toBase()
            ->get(['program_id', 'status', DB::raw('sum(commission) as total')]);
        $programs = AffiliateProgram::withCount(['links as active_links_count' => fn ($q) => $q->where('status', 'active')])
            ->orderBy('name')->get()
            ->map(fn ($p) => [
                'name' => $p->name,
                'status' => $p->status,
                'active_links' => $p->active_links_count,
                'clicks' => $programClicks[$p->id] ?? 0,
                'confirmed' => $programCommission->where('program_id', $p->id)->whereIn('status', ['approved', 'paid'])->sum(fn ($r) => (float) $r->total),
                'pending' => $programCommission->where('program_id', $p->id)->where('status', 'pending')->sum(fn ($r) => (float) $r->total),
            ]);

        $commission = AffiliateConversion::where('reported_at', '>=', $startLocal->toDateString());

        return view('livewire.studio.analytics', [
            'daily' => $clicks->daily,
            'maxDaily' => max(1, ...array_values($clicks->daily)),
            'totalClicks' => $clicks->total(),
            'topLinks' => $topLinks,
            'perLink' => $clicks->perLink,
            'articles' => [
                'Terbit' => Article::where('status', ArticleStatus::Published)->count(),
                'Terbit dalam rentang ini' => Article::where('status', ArticleStatus::Published)->where('published_at', '>=', $startUtc)->count(),
                'Menunggu review' => Article::where('status', ArticleStatus::Review)->count(),
                'Draf' => Article::where('status', ArticleStatus::Draft)->count(),
            ],
            'commissionConfirmed' => (clone $commission)->whereIn('status', [ConversionStatus::Approved, ConversionStatus::Paid])->sum('commission'),
            'commissionPending' => (clone $commission)->where('status', ConversionStatus::Pending)->sum('commission'),
            'aiCost' => AiUsageLog::where('created_at', '>=', $startUtc)->sum('cost_idr'),
            'aiCount' => AiGeneration::where('created_at', '>=', $startUtc)->count(),
            'ga4' => SiteSetting::get('ga4_measurement_id'),
            'programs' => $programs,
        ]);
    }
}
