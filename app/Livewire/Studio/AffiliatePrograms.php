<?php

namespace App\Livewire\Studio;

use App\Enums\ActiveStatus;
use App\Livewire\Concerns\HasNotice;
use App\Livewire\Concerns\RequiresCatalogAccess;
use App\Models\ActivityLog;
use App\Models\AffiliateProgram;
use App\Modules\Affiliate\AffiliateUrlGuard;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.studio')]
#[Title('Program Affiliate')]
class AffiliatePrograms extends Component
{
    use HasNotice, RequiresCatalogAccess;

    public ?string $editingId = null;

    public string $name = '';

    public string $terms_url = '';

    /** Daftar domain yang diizinkan, satu per baris. Contoh: *.shopee.co.id */
    public string $allowed_hosts = '';

    public string $status = 'active';

    public function edit(string $id): void
    {
        $program = AffiliateProgram::findOrFail($id);
        $this->editingId = $program->id;
        $this->name = $program->name;
        $this->terms_url = (string) $program->terms_url;
        $this->allowed_hosts = implode("\n", $program->allowed_hosts ?? []);
        $this->status = $program->status->value;
        $this->resetValidation();
    }

    public function cancel(): void
    {
        $this->reset(['editingId', 'name', 'terms_url', 'allowed_hosts', 'status']);
        $this->resetValidation();
    }

    public function save(AffiliateUrlGuard $guard): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'terms_url' => ['nullable', 'url:https', 'max:2048'],
            'allowed_hosts' => ['required', 'string', 'max:2000', 'regex:/^[a-z0-9.*\-\s]+$/i'],
            'status' => ['required', Rule::enum(ActiveStatus::class)],
        ], [
            'allowed_hosts.regex' => 'Domain hanya boleh berisi huruf, angka, titik, tanda hubung, dan *.',
        ], ['name' => 'nama', 'terms_url' => 'URL ketentuan', 'allowed_hosts' => 'domain yang diizinkan']);

        $data['allowed_hosts'] = collect(preg_split('/\s+/', Str::lower($data['allowed_hosts'])))
            ->filter()->unique()->values()->all();

        $program = AffiliateProgram::updateOrCreate(['id' => $this->editingId], $data);
        ActivityLog::record($this->editingId ? 'program.updated' : 'program.created', $program);

        // Link lama yang domainnya tidak lagi diizinkan langsung dinonaktifkan,
        // supaya website tidak menampilkan tombol beli yang berujung 404.
        $disabled = 0;
        foreach ($program->links()->where('status', ActiveStatus::Active)->get() as $link) {
            if (! $guard->isAllowed($link->affiliate_url, $program)) {
                $link->update(['status' => ActiveStatus::Inactive]);
                ActivityLog::record('affiliate_link.auto_disabled', $link);
                $disabled++;
            }
        }

        $this->notify('Program "'.$program->name.'" disimpan.'
            .($disabled ? " $disabled link dinonaktifkan karena domainnya tidak lagi diizinkan." : ''));
        $this->cancel();
    }

    public function render()
    {
        return view('livewire.studio.affiliate-programs', [
            'programs' => AffiliateProgram::withCount('links')->orderBy('name')->get(),
        ]);
    }
}
