<div class="space-y-6">
    <div class="flex flex-wrap items-center gap-2 text-sm">
        <span class="text-slate-500">Rentang:</span>
        @foreach (\App\Livewire\Studio\Analytics::RANGES as $r)
            <button wire:click="$set('days', {{ $r }})" @class(['rounded-full px-3 py-1', 'bg-navy text-white' => $days === $r, 'bg-slate-100 text-slate-600' => $days !== $r])>{{ $r }} hari</button>
        @endforeach
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="card"><p class="text-sm text-slate-500">Klik affiliate</p><p class="mt-1 text-3xl font-bold text-navy">{{ number_format($totalClicks, 0, ',', '.') }}</p></div>
        <div class="card"><p class="text-sm text-slate-500">Komisi disetujui + dibayar</p><p class="mt-1 text-2xl font-bold text-brand-green">{{ \App\Support\Money::idr($commissionConfirmed) }}</p></div>
        <div class="card"><p class="text-sm text-slate-500">Komisi menunggu</p><p class="mt-1 text-2xl font-bold text-navy">{{ \App\Support\Money::idr($commissionPending) }}</p></div>
        <div class="card"><p class="text-sm text-slate-500">Biaya AI ({{ $aiCount }} permintaan)</p><p class="mt-1 text-2xl font-bold text-navy">{{ \App\Support\Money::idr($aiCost) }}</p></div>
    </div>
    <p class="text-xs text-slate-500">
        Klik = orang yang membuka tautan toko, bukan pembelian. Komisi hanya dari laporan resmi yang Anda catat.
        Data pengunjung (page view) ada di Google Analytics 4{{ $ga4 ? ' ('.$ga4.')' : ' — belum diatur di Pengaturan' }}.
    </p>

    <div class="card">
        <h2 class="mb-3 font-semibold text-navy">Klik affiliate per hari (WIB)</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <tbody>
                    @foreach (array_reverse($daily, true) as $date => $count)
                        <tr wire:key="d-{{ $date }}">
                            <td class="w-28 py-0.5 whitespace-nowrap text-slate-500">{{ \Illuminate\Support\Carbon::parse($date)->translatedFormat('D, d M') }}</td>
                            <td class="py-0.5">
                                <div class="flex items-center gap-2">
                                    <div class="h-3 rounded bg-brand-green" style="width: {{ $count ? max(1, round($count / $maxDaily * 100)) : 0 }}%"></div>
                                    <span class="tabular-nums text-slate-700">{{ $count }}</span>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="card overflow-x-auto">
        <h2 class="mb-3 font-semibold text-navy">Perbandingan program affiliate</h2>
        <table class="w-full text-left text-sm">
            <thead class="text-xs uppercase text-slate-500"><tr><th class="py-2">Program</th><th class="text-right">Link aktif</th><th class="text-right">Klik</th><th class="text-right">Komisi disetujui + dibayar</th><th class="text-right">Komisi menunggu</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($programs as $p)
                    <tr>
                        <td class="py-2">{{ $p['name'] }} @if ($p['status']->value !== 'active')<span class="text-xs text-slate-400">(nonaktif)</span>@endif</td>
                        <td class="text-right tabular-nums">{{ $p['active_links'] }}</td>
                        <td class="text-right tabular-nums">{{ number_format($p['clicks'], 0, ',', '.') }}</td>
                        <td class="text-right tabular-nums">{{ \App\Support\Money::idr($p['confirmed']) }}</td>
                        <td class="text-right tabular-nums">{{ \App\Support\Money::idr($p['pending']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-4 text-center text-slate-500">Belum ada program affiliate.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="card overflow-x-auto lg:col-span-2">
            <h2 class="mb-3 font-semibold text-navy">Link dengan klik terbanyak</h2>
            <table class="w-full text-left text-sm">
                <thead class="text-xs uppercase text-slate-500"><tr><th class="py-2">Produk</th><th>Program</th><th class="text-right">Klik</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($topLinks as $link)
                        <tr wire:key="t-{{ $link->id }}">
                            <td class="py-2">{{ $link->product->name }}</td>
                            <td>{{ $link->program->name }}</td>
                            <td class="text-right tabular-nums">{{ number_format($perLink[$link->id] ?? 0, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="py-6 text-center text-slate-500">Belum ada klik pada rentang ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card">
            <h2 class="mb-3 font-semibold text-navy">Artikel</h2>
            <dl class="space-y-2 text-sm">
                @foreach ($articles as $label => $value)
                    <div class="flex justify-between"><dt class="text-slate-500">{{ $label }}</dt><dd class="font-semibold tabular-nums">{{ $value }}</dd></div>
                @endforeach
            </dl>
        </div>
    </div>
</div>
