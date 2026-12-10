<?php

namespace App\Livewire\Studio;

use App\Enums\ActiveStatus;
use App\Enums\ConversionStatus;
use App\Livewire\Concerns\HasNotice;
use App\Livewire\Concerns\RequiresCatalogAccess;
use App\Models\ActivityLog;
use App\Models\AffiliateClick;
use App\Models\AffiliateConversion;
use App\Models\AffiliateLink;
use App\Models\AffiliateProgram;
use App\Modules\Affiliate\AffiliateLinkActivator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.studio')]
#[Title('Kelola Affiliate')]
class AffiliateManager extends Component
{
    use HasNotice, RequiresCatalogAccess, WithPagination;

    /** Link yang belum dicek selama ini dianggap perlu dicek ulang. */
    public const STALE_DAYS = 30;

    #[Url]
    public string $tab = 'links';

    #[Url]
    public bool $onlyStale = false;

    // Form komisi
    public ?string $program_id = null;

    public string $order_reference = '';

    public string $order_value = '';

    public string $commission = '';

    public string $status = 'pending';

    public string $reported_at = '';

    public string $note = '';

    public function mount(): void
    {
        $this->reported_at = now(config('syahara.timezone'))->toDateString();
        $this->program_id = AffiliateProgram::value('id');
    }

    public function updatedOnlyStale(): void
    {
        $this->resetPage('links');
    }

    public function markChecked(string $id): void
    {
        $link = AffiliateLink::findOrFail($id);
        $link->update(['checked_at' => now()]);
        ActivityLog::record('affiliate_link.checked', $link);
        $this->notify('Link ditandai sudah dicek.');
    }

    public function toggleLink(string $id, AffiliateLinkActivator $activator): void
    {
        $link = AffiliateLink::with('program')->findOrFail($id);

        if ($error = $activator->toggle($link)) {
            $this->notify($error, 'error');
        }
    }

    public function saveConversion(): void
    {
        $data = $this->validate([
            'program_id' => ['required', 'exists:affiliate_programs,id'],
            'order_reference' => ['required', 'string', 'max:100',
                Rule::unique('affiliate_conversions')->where('program_id', $this->program_id)],
            'order_value' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'commission' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'status' => ['required', Rule::enum(ConversionStatus::class)],
            'reported_at' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now(config('syahara.timezone'))->toDateString()],
            'note' => ['nullable', 'string', 'max:500'],
        ], attributes: [
            'program_id' => 'program', 'order_reference' => 'nomor pesanan', 'order_value' => 'nilai pesanan',
            'commission' => 'komisi', 'reported_at' => 'tanggal laporan', 'note' => 'catatan',
        ]);

        $data['order_value'] = $data['order_value'] === '' ? null : $data['order_value'];
        $conversion = AffiliateConversion::create([...$data, 'created_by' => auth()->id()]);
        ActivityLog::record('conversion.created', $conversion);

        $this->reset(['order_reference', 'order_value', 'commission', 'note']);
        $this->notify('Komisi dicatat.');
    }

    public function setConversionStatus(string $id, string $status): void
    {
        $conversion = AffiliateConversion::findOrFail($id);
        $newStatus = ConversionStatus::tryFrom($status);

        if (! $newStatus) {
            $this->notify('Status komisi tidak dikenal.', 'error');

            return;
        }

        $conversion->update(['status' => $newStatus]);
        ActivityLog::record('conversion.status', $conversion);
    }

    public function render()
    {
        $since = now()->subDays(30);
        $clicks30 = AffiliateClick::where('clicked_at', '>=', $since)
            ->select('affiliate_link_id', DB::raw('count(*) as total'))
            ->groupBy('affiliate_link_id')->pluck('total', 'affiliate_link_id');

        $staleBefore = now()->subDays(self::STALE_DAYS);

        $links = AffiliateLink::with(['product', 'program'])
            ->when($this->onlyStale, fn ($q) => $q->where('status', ActiveStatus::Active)
                ->where(fn ($q) => $q->whereNull('checked_at')->orWhere('checked_at', '<', $staleBefore)))
            // Yang belum pernah dicek tampil paling atas (sama di PostgreSQL & SQLite), lalu urutan stabil.
            ->orderByRaw('checked_at is not null')->orderBy('checked_at')->orderBy('id')
            ->paginate(20, pageName: 'links');

        $conversions = AffiliateConversion::with('program')->latest('reported_at')->orderByDesc('id')->paginate(20, pageName: 'komisi');

        // Dijumlahkan di database (decimal), bukan dengan float di PHP.
        $commissionTotals = [
            'confirmed' => AffiliateConversion::whereIn('status', [ConversionStatus::Approved, ConversionStatus::Paid])->sum('commission'),
            'pending' => AffiliateConversion::where('status', ConversionStatus::Pending)->sum('commission'),
        ];

        return view('livewire.studio.affiliate-manager', [
            'links' => $links,
            'clicks30' => $clicks30,
            'staleBefore' => $staleBefore,
            'staleCount' => AffiliateLink::where('status', ActiveStatus::Active)
                ->where(fn ($q) => $q->whereNull('checked_at')->orWhere('checked_at', '<', $staleBefore))->count(),
            'totalClicks30' => $clicks30->sum(),
            'conversions' => $conversions,
            'commissionTotals' => $commissionTotals,
            'programs' => AffiliateProgram::orderBy('name')->get(),
            'statuses' => ConversionStatus::cases(),
        ]);
    }
}
