<?php

namespace App\Livewire\Studio;

use App\Models\SecurityEvent;
use App\Modules\Monitoring\SecurityAudit;
use App\Modules\Monitoring\SystemHealth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Monitoring kondisi aplikasi, server, dan keamanan. Diperbarui otomatis tiap 30 detik. */
#[Layout('layouts.studio')]
#[Title('Monitoring')]
class SystemMonitor extends Component
{
    #[Url(as: 'tab')]
    public string $tab = 'sistem';

    #[Url(as: 'jenis')]
    public string $type = '';

    public function boot(): void
    {
        Gate::authorize('manage-settings');
    }

    public function render(SystemHealth $health, SecurityAudit $audit)
    {
        $this->tab = in_array($this->tab, ['sistem', 'keamanan'], true) ? $this->tab : 'sistem';
        $this->type = array_key_exists($this->type, SecurityEvent::LABELS) ? $this->type : '';

        $data = ['tab' => $this->tab];
        if ($this->tab === 'sistem') {
            $report = $health->report();
            $data += [
                'report' => $report,
                'overall' => SecurityAudit::overall(array_merge(...array_values($report))),
                'logErrors' => $health->errorLines(8),
            ];
        } else {
            $checks = $audit->configChecks();
            $data += [
                'checks' => $checks,
                'overall' => SecurityAudit::overall($checks),
                'counts' => $audit->counts(24),
                'topIps' => $audit->topIps(24),
                'events' => SecurityEvent::with('user:id,name')
                    ->when($this->type, fn ($q) => $q->where('type', $this->type))
                    ->latest('created_at')->limit(30)->get(),
            ];
        }

        return view('livewire.studio.system-monitor', $data);
    }
}
