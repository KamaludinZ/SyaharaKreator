<div class="max-w-2xl space-y-6">
    <x-studio-notice :message="$notice" :type="$noticeType" />

    <form wire:submit="save" class="card space-y-5">
        <div>
            <label class="label" for="contact_email">Email kontak (tampil di halaman Kontak)</label>
            <input id="contact_email" type="email" wire:model="contact_email" class="input">
            @error('contact_email')<p class="field-error">{{ $message }}</p>@enderror
        </div>

        <div>
            <label class="label" for="ga4">Google Analytics 4 — Measurement ID</label>
            <input id="ga4" wire:model="ga4_measurement_id" class="input font-mono" placeholder="G-XXXXXXXXXX">
            <p class="mt-1 text-xs text-slate-500">Kode GA4 hanya dipasang di website production. Kosongkan untuk mematikan.</p>
            @error('ga4_measurement_id')<p class="field-error">{{ $message }}</p>@enderror
        </div>

        <div>
            <label class="label" for="gsc">Google Search Console — kode verifikasi</label>
            <input id="gsc" wire:model="gsc_verification" class="input font-mono" placeholder="isi content dari meta google-site-verification">
            @error('gsc_verification')<p class="field-error">{{ $message }}</p>@enderror
        </div>

        <fieldset class="space-y-3 rounded-lg border border-slate-200 p-4">
            <legend class="px-1 text-sm font-semibold text-navy">Google AdSense</legend>
            <div>
                <label class="label" for="ads">ID penerbit</label>
                <input id="ads" wire:model="adsense_client" class="input font-mono" placeholder="ca-pub-1234567890123456">
                @error('adsense_client')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="adsense_enabled"> Aktifkan iklan (Auto ads) di website</label>
            <p class="text-xs text-slate-500">Aktifkan hanya setelah situs disetujui AdSense. File <code>/ads.txt</code> dibuat otomatis dari ID ini. Iklan tidak pernah tampil di Studio.</p>
        </fieldset>

        <button class="btn btn-primary">Simpan pengaturan</button>
    </form>
</div>
