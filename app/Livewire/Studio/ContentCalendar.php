<?php

namespace App\Livewire\Studio;

use App\Enums\ArticleStatus;
use App\Livewire\Concerns\RequiresContentAccess;
use App\Models\Article;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Kalender konten: rencana tayang, jadwal terbit, dan artikel yang sudah terbit per bulan (WIB). */
#[Layout('layouts.studio')]
#[Title('Kalender Konten')]
class ContentCalendar extends Component
{
    use RequiresContentAccess;

    #[Url(as: 'bulan')]
    public string $month = '';

    #[Url(as: 'saya')]
    public bool $mine = false;

    private function monthStart(): Carbon
    {
        $tz = config('syahara.timezone');
        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $this->month)) {
            return Carbon::createFromFormat('Y-m-d', $this->month.'-01', $tz)->startOfDay();
        }
        $this->month = now($tz)->format('Y-m');

        return now($tz)->startOfMonth();
    }

    public function shift(int $months): void
    {
        $this->month = $this->monthStart()->addMonthsNoOverflow($months > 0 ? 1 : -1)->format('Y-m');
    }

    public function render()
    {
        $tz = config('syahara.timezone');
        $start = $this->monthStart();
        $end = $start->copy()->endOfMonth();
        $scope = fn ($q) => $q->when($this->mine, fn ($q) => $q->where(fn ($w) => $w->where('assigned_to', auth()->id())->orWhere('author_id', auth()->id())));

        $planned = Article::where('status', '!=', ArticleStatus::Published)
            ->whereBetween('planned_at', [$start->toDateString(), $end->toDateString()])
            ->tap($scope)->with('assignee')->get(['id', 'title', 'status', 'planned_at', 'assigned_to']);

        $published = Article::where('status', ArticleStatus::Published)
            ->whereBetween('published_at', [$start->copy()->utc(), $end->copy()->utc()])
            ->tap($scope)->with('assignee')->get(['id', 'title', 'status', 'published_at', 'assigned_to']);

        $days = [];
        foreach ($planned as $a) {
            $days[$a->planned_at->toDateString()][] = ['article' => $a, 'kind' => 'rencana'];
        }
        foreach ($published as $a) {
            $local = $a->published_at->copy()->timezone($tz);
            $days[$local->toDateString()][] = ['article' => $a, 'kind' => $a->published_at->isFuture() ? 'terjadwal' : 'terbit'];
        }
        ksort($days);

        $overdue = Article::where('status', '!=', ArticleStatus::Published)
            ->where('planned_at', '<', now($tz)->toDateString())
            ->tap($scope)->with('assignee')->orderBy('planned_at')->limit(20)
            ->get(['id', 'title', 'status', 'planned_at', 'assigned_to']);

        return view('livewire.studio.content-calendar', [
            'start' => $start,
            'days' => $days,
            'overdue' => $overdue,
            'unplanned' => Article::whereIn('status', [ArticleStatus::Draft, ArticleStatus::Review])->whereNull('planned_at')->tap($scope)->count(),
        ]);
    }
}
