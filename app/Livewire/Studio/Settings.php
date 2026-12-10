<?php

namespace App\Livewire\Studio;

use App\Livewire\Concerns\HasNotice;
use App\Models\ActivityLog;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.studio')]
#[Title('Pengaturan Situs')]
class Settings extends Component
{
    use HasNotice;

    /** Kunci yang boleh diubah dari halaman ini. */
    public const KEYS = ['contact_email', 'ga4_measurement_id', 'gsc_verification', 'adsense_client', 'adsense_enabled'];

    public string $contact_email = '';

    public string $ga4_measurement_id = '';

    public string $gsc_verification = '';

    public string $adsense_client = '';

    public bool $adsense_enabled = false;

    public function bootSettings(): void
    {
        Gate::authorize('manage-settings');
    }

    public function mount(): void
    {
        $this->contact_email = (string) SiteSetting::get('contact_email', config('syahara.contact_email'));
        $this->ga4_measurement_id = (string) SiteSetting::get('ga4_measurement_id');
        $this->gsc_verification = (string) SiteSetting::get('gsc_verification');
        $this->adsense_client = (string) SiteSetting::get('adsense_client');
        $this->adsense_enabled = SiteSetting::get('adsense_enabled') === '1';
    }

    public function save(): void
    {
        $this->ga4_measurement_id = strtoupper(trim($this->ga4_measurement_id));
        $this->adsense_client = strtolower(trim($this->adsense_client));
        $this->gsc_verification = trim($this->gsc_verification);

        $data = $this->validate([
            'contact_email' => ['nullable', 'email', 'max:150'],
            'ga4_measurement_id' => ['nullable', 'regex:/^G-[A-Z0-9]{4,20}$/'],
            'gsc_verification' => ['nullable', 'regex:/^[A-Za-z0-9_-]{10,100}$/'],
            'adsense_client' => ['nullable', 'regex:/^ca-pub-\d{10,20}$/', 'required_if_accepted:adsense_enabled'],
            'adsense_enabled' => ['boolean'],
        ], [
            'ga4_measurement_id.regex' => 'Format GA4 Measurement ID: G-XXXXXXX.',
            'gsc_verification.regex' => 'Isi hanya kode di dalam content="..." dari tag verifikasi Search Console.',
            'adsense_client.regex' => 'Format AdSense: ca-pub-1234567890123456.',
            'adsense_client.required_if_accepted' => 'Isi ID AdSense sebelum mengaktifkan iklan.',
        ], [
            'contact_email' => 'email kontak',
        ]);

        foreach ($data as $key => $value) {
            SiteSetting::put($key, is_bool($value) ? ($value ? '1' : '0') : ($value !== '' ? $value : null));
        }

        ActivityLog::record('settings.updated');
        $this->notify('Pengaturan disimpan.');
    }

    public function render()
    {
        return view('livewire.studio.settings');
    }
}
