<div class="space-y-6" @if ($status && $status['state'] === 'running') wire:poll.3s @endif>
    <x-studio-notice :message="$notice" :type="$noticeType" />

    <section class="card">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="max-w-2xl">
                <h2 class="font-extrabold text-ink">Cadangkan data</h2>
                <p class="mt-1 text-sm text-slate-600">
                    Backup berisi <strong>seluruh database</strong> (produk, artikel, harga, klik, pengguna, pengaturan) dan <strong>semua file media</strong>.
                    Backup otomatis dibuat setiap hari pukul 02.30 WIB; {{ config('syahara.backup.keep') }} backup otomatis terakhir disimpan.
                </p>
            </div>
            <button wire:click="create" wire:loading.attr="disabled" class="btn-orange" @disabled($status && $status['state'] === 'running')>Buat backup sekarang</button>
        </div>

        @if ($status)
            <div @class([
                'mt-4 flex items-center gap-3 rounded-xl border-2 px-4 py-3 text-sm',
                'border-sun bg-sun-100 text-ink' => $status['state'] === 'running',
                'border-green-600/40 bg-green-50 text-green-900' => $status['state'] === 'done',
                'border-red-600/40 bg-red-50 text-red-900' => $status['state'] === 'failed',
            ]) role="status">
                @if ($status['state'] === 'running')
                    <svg class="h-5 w-5 shrink-0 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".25" stroke-width="3"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                @endif
                <span><strong>{{ ['running' => 'Berjalan', 'done' => 'Selesai', 'failed' => 'Gagal'][$status['state']] ?? '' }}:</strong> {{ $status['message'] }}
                    <span class="text-xs opacity-70">({{ \Illuminate\Support\Carbon::createFromTimestamp($status['at'])->timezone(config('syahara.timezone'))->format('d/m H:i') }} WIB)</span></span>
            </div>
        @endif
    </section>

    @if ($restoreName)
        <section class="rounded-2xl border-2 border-red-600 bg-red-50 p-5" wire:key="restore-{{ $restoreName }}">
            <h2 class="display text-xl text-red-900">Pulihkan dari {{ $restoreName }}?</h2>
            <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-red-900">
                <li><strong>Semua data saat ini akan diganti</strong> dengan isi backup (database dan file media).</li>
                <li>Sebelum memulihkan, sistem otomatis membuat <strong>backup pengaman</strong> dari data saat ini.</li>
                <li>Setelah selesai, Anda mungkin perlu login ulang.</li>
            </ul>
            <form wire:submit="restore" class="mt-4 grid gap-3 sm:grid-cols-2">
                <div>
                    <label class="label" for="confirmText">Ketik <strong>PULIHKAN</strong></label>
                    <input id="confirmText" wire:model="confirmText" class="input" autocomplete="off">
                    @error('confirmText')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label" for="restorePassword">Password Anda</label>
                    <input id="restorePassword" type="password" wire:model="password" class="input" autocomplete="current-password">
                    @error('password')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div class="flex gap-2 sm:col-span-2">
                    <button class="btn border-2 border-ink bg-red-600 text-white hover:bg-red-700">Ya, pulihkan sekarang</button>
                    <button type="button" wire:click="cancelRestore" class="btn-ghost">Batal</button>
                </div>
            </form>
        </section>
    @endif

    <section class="card overflow-x-auto">
        <div class="flex flex-wrap items-end justify-between gap-2">
            <h2 class="font-extrabold text-ink">Daftar backup</h2>
            <p class="text-xs text-slate-500">
                {{ $backups->count() }} file · total {{ \App\Modules\Monitoring\SystemHealth::bytes($totalSize) }}
                @if ($free) · sisa disk {{ \App\Modules\Monitoring\SystemHealth::bytes($free) }}@endif
            </p>
        </div>
        <table class="mt-3 w-full text-left text-sm">
            <thead class="text-xs text-slate-500 uppercase"><tr><th class="py-2">Waktu (WIB)</th><th>Nama file</th><th>Ukuran</th><th class="text-right">Aksi</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($backups as $b)
                    <tr wire:key="b-{{ $b['name'] }}">
                        <td class="py-2 whitespace-nowrap">{{ $b['created_at']->timezone(config('syahara.timezone'))->format('d M Y H:i') }}</td>
                        <td class="font-mono text-xs">{{ $b['name'] }}
                            @if ($b['auto'])<span class="badge ml-1 bg-slate-100 text-slate-600">otomatis</span>@endif
                            @if (str_contains($b['name'], 'sebelum-pulihkan'))<span class="badge ml-1 bg-sun-100 text-ink">pengaman</span>@endif
                        </td>
                        <td class="whitespace-nowrap">{{ \App\Modules\Monitoring\SystemHealth::bytes($b['size']) }}</td>
                        <td class="py-2 text-right whitespace-nowrap">
                            <a href="{{ route('studio.backups.download', $b['name']) }}" class="btn-ghost px-2.5 py-1 text-xs">Unduh</a>
                            <button wire:click="askRestore('{{ $b['name'] }}')" class="btn-ghost px-2.5 py-1 text-xs">Pulihkan</button>
                            <button wire:click="delete('{{ $b['name'] }}')" wire:confirm="Hapus backup {{ $b['name'] }}? File yang dihapus tidak bisa dikembalikan." class="btn-ghost px-2.5 py-1 text-xs text-red-700">Hapus</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-6 text-center text-slate-500">Belum ada backup. Tekan "Buat backup sekarang".</td></tr>
                @endforelse
            </tbody>
        </table>
        <p class="mt-3 text-xs text-slate-500">
            Penting: backup tersimpan di server yang sama. <strong>Unduh backup secara berkala</strong> (misalnya seminggu sekali) dan simpan di tempat lain
            (laptop/Google Drive), agar data tetap aman bila VPS rusak.
        </p>
    </section>

    <section class="card">
        <h2 class="font-extrabold text-ink">Unggah file backup</h2>
        <p class="mt-1 text-sm text-slate-600">Untuk memindahkan data dari server lain, atau memulihkan backup yang pernah Anda unduh. Maks. 50 MB.</p>
        <form method="POST" action="{{ route('studio.backups.upload') }}" enctype="multipart/form-data" class="mt-3 flex flex-wrap items-center gap-3">
            @csrf
            <input type="file" name="backup" accept=".zip" required class="text-sm file:mr-3 file:rounded-lg file:border-2 file:border-ink file:bg-white file:px-3 file:py-1.5 file:font-semibold">
            <button class="btn-outline-ink">Unggah</button>
        </form>
        @error('backup')<p class="field-error">{{ $message }}</p>@enderror
        <p class="mt-2 text-xs text-slate-500">File besar: salin langsung ke folder <code>storage/app/private/backups</code> di server, maka akan muncul di daftar.</p>
    </section>
</div>
