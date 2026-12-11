<div class="space-y-6" wire:poll.30s>
    @php
        $banner = [
            'ok' => ['bg-green-50 border-green-600/40 text-green-900', 'Semua normal'],
            'warn' => ['bg-sun-100 border-sun text-ink', 'Ada yang perlu diperhatikan'],
            'fail' => ['bg-red-50 border-red-600/50 text-red-900', 'Ada masalah yang harus segera diperbaiki'],
        ][$overall];
    @endphp

    <div class="flex flex-wrap items-center justify-between gap-3">
        <nav class="inline-flex rounded-xl border-2 border-ink bg-white p-1 text-sm font-bold" aria-label="Pilih monitoring">
            <button wire:click="$set('tab', 'sistem')" @class(['rounded-lg px-4 py-1.5', 'bg-ink text-white' => $tab === 'sistem', 'text-slate-600 hover:text-ink' => $tab !== 'sistem'])>Kondisi sistem</button>
            <button wire:click="$set('tab', 'keamanan')" @class(['rounded-lg px-4 py-1.5', 'bg-ink text-white' => $tab === 'keamanan', 'text-slate-600 hover:text-ink' => $tab !== 'keamanan'])>Keamanan</button>
        </nav>
        <p class="text-xs text-slate-500">Diperbarui otomatis tiap 30 detik · terakhir {{ now()->timezone(config('syahara.timezone'))->format('H:i:s') }} WIB</p>
    </div>

    <div class="flex items-center gap-3 rounded-2xl border-2 px-5 py-4 {{ $banner[0] }}" role="status">
        <x-status-dot :status="$overall" class="sr-only" />
        <span class="display text-xl">{{ $banner[1] }}</span>
    </div>

    @if ($tab === 'sistem')
        @foreach ($report as $group => $checks)
            <section class="card">
                <h2 class="font-extrabold text-ink">{{ $group }}</h2>
                <ul class="mt-3 divide-y divide-dashed divide-slate-200">
                    @foreach ($checks as $c)
                        <li class="grid gap-1 py-3 sm:grid-cols-[14rem_7rem_1fr] sm:items-center sm:gap-4">
                            <span class="text-sm font-semibold text-ink">{{ $c['name'] }}</span>
                            <x-status-dot :status="$c['status']" />
                            <span class="text-sm text-slate-700">
                                {{ $c['value'] }}
                                @isset($c['percent'])
                                    <span class="mt-1.5 block h-2 max-w-sm overflow-hidden rounded-full bg-slate-100">
                                        <span @class(['block h-full rounded-full', 'bg-brand-green' => $c['status'] === 'ok', 'bg-sun' => $c['status'] === 'warn', 'bg-red-600' => $c['status'] === 'fail', 'bg-slate-400' => $c['status'] === 'info']) style="width: {{ max(2, min(100, (int) $c['percent'])) }}%"></span>
                                    </span>
                                @endisset
                                @if ($c['hint'])<span class="mt-0.5 block text-xs text-slate-500">{{ $c['hint'] }}</span>@endif
                            </span>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach

        <section class="card">
            <h2 class="font-extrabold text-ink">Error terbaru di log</h2>
            @if (empty($logErrors))
                <p class="mt-2 text-sm text-slate-500">Tidak ada error tercatat. 👍</p>
            @else
                <ul class="mt-3 space-y-2 text-sm">
                    @foreach ($logErrors as $e)
                        <li class="rounded-lg bg-red-50 px-3 py-2"><span class="font-mono text-xs text-red-800">{{ $e['time'] }} UTC</span><br><span class="break-words text-slate-800">{{ $e['message'] }}</span></li>
                    @endforeach
                </ul>
            @endif
            <p class="mt-3 text-xs text-slate-500">Log lengkap ada di <code>storage/logs/laravel.log</code> di server.</p>
        </section>
    @else
        <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-5">
            @foreach ($counts as $type => $n)
                @php($bad = $type !== \App\Models\SecurityEvent::LOGIN_SUCCESS && $n > 0)
                <button wire:click="$set('type', '{{ $type }}')" @class(['card text-left transition hover:border-ink', 'ring-2 ring-ink' => $this->type === $type])>
                    <p class="text-xs font-medium text-slate-500">{{ \App\Models\SecurityEvent::LABELS[$type] }} · 24 jam</p>
                    <p @class(['display mt-1 text-2xl', 'text-red-700' => $bad && $n >= 10, 'text-ink' => ! ($bad && $n >= 10)])>{{ number_format($n, 0, ',', '.') }}</p>
                </button>
            @endforeach
        </div>

        <section class="card">
            <h2 class="font-extrabold text-ink">Pemeriksaan konfigurasi keamanan</h2>
            <ul class="mt-3 divide-y divide-dashed divide-slate-200">
                @foreach ($checks as $c)
                    <li class="grid gap-1 py-3 sm:grid-cols-[14rem_7rem_1fr] sm:items-center sm:gap-4">
                        <span class="text-sm font-semibold text-ink">{{ $c['name'] }}</span>
                        <x-status-dot :status="$c['status']" />
                        <span class="text-sm text-slate-700">{{ $c['value'] }}@if ($c['hint'])<span class="mt-0.5 block text-xs text-slate-500">{{ $c['hint'] }}</span>@endif</span>
                    </li>
                @endforeach
            </ul>
            <p class="mt-3 text-xs text-slate-500">Perlindungan yang sudah aktif: captcha + batas 5 percobaan login per menit, hak akses dicek di server, header keamanan, cookie HttpOnly, dan file unggahan tidak bisa dijalankan sebagai kode.</p>
        </section>

        <div class="grid gap-6 lg:grid-cols-3">
            <section class="card">
                <h2 class="font-extrabold text-ink">IP paling sering gagal (24 jam)</h2>
                @forelse ($topIps as $row)
                    <div class="flex items-center justify-between border-b border-dashed border-slate-200 py-2 text-sm last:border-0">
                        <span class="font-mono">{{ $row->ip ?? '—' }}</span>
                        <span class="badge bg-red-50 text-red-800">{{ $row->total }}×</span>
                    </div>
                @empty
                    <p class="mt-2 text-sm text-slate-500">Tidak ada percobaan gagal.</p>
                @endforelse
                <p class="mt-3 text-xs text-slate-500">Bila satu IP terus mencoba, blokir IP tersebut di firewall VPS/Coolify.</p>
            </section>

            <section class="card overflow-x-auto lg:col-span-2">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="font-extrabold text-ink">Kejadian terbaru</h2>
                    <select wire:model.live="type" class="input w-auto py-1 text-xs" aria-label="Saring jenis kejadian">
                        <option value="">Semua jenis</option>
                        @foreach (\App\Models\SecurityEvent::LABELS as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach
                    </select>
                </div>
                <table class="mt-3 w-full text-left text-sm">
                    <thead class="text-xs text-slate-500 uppercase"><tr><th class="py-2">Waktu (WIB)</th><th>Kejadian</th><th>Akun</th><th>IP</th><th>Halaman</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($events as $e)
                            <tr wire:key="ev-{{ $e->id }}">
                                <td class="py-2 whitespace-nowrap">{{ $e->created_at->timezone(config('syahara.timezone'))->format('d/m H:i:s') }}</td>
                                <td><span @class(['badge', 'bg-green-50 text-green-800' => $e->type === 'login_success' || str_starts_with($e->type, 'backup'), 'bg-red-50 text-red-800' => ! ($e->type === 'login_success' || str_starts_with($e->type, 'backup'))])>{{ $e->label() }}</span></td>
                                <td class="max-w-[12rem] truncate" title="{{ $e->email }}">{{ $e->user?->name ?? $e->email ?? '—' }}</td>
                                <td class="font-mono text-xs">{{ $e->ip ?? '—' }}</td>
                                <td class="max-w-[10rem] truncate text-xs text-slate-500" title="{{ $e->path }}">{{ $e->path ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-6 text-center text-slate-500">Belum ada kejadian.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <p class="mt-3 text-xs text-slate-500">Catatan disimpan 90 hari.</p>
            </section>
        </div>
    @endif
</div>
