<div class="space-y-6">
    <x-studio-notice :message="$notice" :type="$noticeType" />

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="card"><p class="text-sm text-slate-500">Klik 30 hari</p><p class="mt-1 text-3xl font-bold text-navy">{{ number_format($totalClicks30, 0, ',', '.') }}</p></div>
        <div class="card"><p class="text-sm text-slate-500">Link perlu dicek ulang</p><p @class(['mt-1 text-3xl font-bold', 'text-brand-orange' => $staleCount, 'text-navy' => ! $staleCount])>{{ $staleCount }}</p></div>
        <div class="card"><p class="text-sm text-slate-500">Komisi disetujui + dibayar</p><p class="mt-1 text-2xl font-bold text-brand-green">{{ \App\Support\Money::idr($commissionTotals['confirmed']) }}</p></div>
        <div class="card"><p class="text-sm text-slate-500">Komisi menunggu</p><p class="mt-1 text-2xl font-bold text-navy">{{ \App\Support\Money::idr($commissionTotals['pending']) }}</p></div>
    </div>
    <p class="text-xs text-slate-500">Klik bukan pembelian. Angka komisi hanya berasal dari laporan resmi program affiliate yang Anda masukkan di tab "Laporan komisi".</p>

    <div class="flex gap-2 border-b border-slate-200 text-sm">
        <button wire:click="$set('tab', 'links')" @class(['border-b-2 px-3 py-2', 'border-navy font-semibold text-navy' => $tab === 'links', 'border-transparent text-slate-500' => $tab !== 'links'])>Link affiliate</button>
        <button wire:click="$set('tab', 'komisi')" @class(['border-b-2 px-3 py-2', 'border-navy font-semibold text-navy' => $tab === 'komisi', 'border-transparent text-slate-500' => $tab !== 'komisi'])>Laporan komisi</button>
    </div>

    @if ($tab === 'links')
        <div class="card overflow-x-auto">
            <label class="mb-3 flex items-center gap-2 text-sm"><input type="checkbox" wire:model.live="onlyStale"> Hanya link aktif yang belum dicek &gt; {{ \App\Livewire\Studio\AffiliateManager::STALE_DAYS }} hari</label>
            <table class="w-full text-left text-sm">
                <thead class="text-xs uppercase text-slate-500"><tr><th class="py-2">Produk</th><th>Program</th><th>Klik 30 hr</th><th>Terakhir dicek</th><th>Status</th><th></th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($links as $link)
                        <tr wire:key="l-{{ $link->id }}">
                            <td class="py-2">
                                <a href="{{ route('studio.products.edit', $link->product) }}" wire:navigate class="font-medium text-navy hover:underline">{{ $link->product->name }}</a>
                                <div class="max-w-xs truncate font-mono text-xs text-slate-400" title="{{ $link->affiliate_url }}">{{ $link->affiliate_url }}</div>
                            </td>
                            <td>{{ $link->program->name }}</td>
                            <td>{{ $clicks30[$link->id] ?? 0 }}</td>
                            <td @class(['text-brand-orange font-medium' => ! $link->checked_at || $link->checked_at->lt($staleBefore)])>
                                {{ $link->checked_at?->timezone(config('syahara.timezone'))->format('d/m/Y') ?? 'Belum pernah' }}
                            </td>
                            <td><span class="badge {{ $link->status->value === 'active' ? 'bg-green-100 text-green-800' : 'bg-slate-200 text-slate-600' }}">{{ $link->status->label() }}</span></td>
                            <td class="space-x-2 whitespace-nowrap text-right">
                                <a href="{{ $link->affiliate_url }}" target="_blank" rel="noopener noreferrer" class="text-slate-500 hover:underline">Buka ↗</a>
                                <button wire:click="markChecked('{{ $link->id }}')" class="text-navy hover:underline">Sudah dicek</button>
                                <button wire:click="toggleLink('{{ $link->id }}')" wire:confirm="{{ $link->status->value === 'active' ? 'Nonaktifkan link ini? Tombol beli akan hilang dari website.' : 'Aktifkan link ini?' }}" class="text-slate-500 hover:underline">{{ $link->status->value === 'active' ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-6 text-center text-slate-500">Tidak ada link.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="mt-4">{{ $links->links() }}</div>
        </div>
    @else
        <div class="grid gap-6 lg:grid-cols-3">
            <form wire:submit="saveConversion" class="card space-y-3 self-start">
                <h2 class="font-semibold text-navy">Catat komisi dari laporan resmi</h2>
                <select wire:model="program_id" class="input" aria-label="Program">
                    @foreach ($programs as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach
                </select>
                @error('program_id')<p class="field-error">{{ $message }}</p>@enderror
                <input wire:model="order_reference" class="input" placeholder="Nomor pesanan / ID konversi">
                @error('order_reference')<p class="field-error">{{ $message }}</p>@enderror
                <input wire:model="order_value" type="number" min="0" class="input" placeholder="Nilai pesanan (opsional)">
                @error('order_value')<p class="field-error">{{ $message }}</p>@enderror
                <input wire:model="commission" type="number" min="0" class="input" placeholder="Komisi (Rp)">
                @error('commission')<p class="field-error">{{ $message }}</p>@enderror
                <div class="grid grid-cols-2 gap-2">
                    <select wire:model="status" class="input" aria-label="Status">
                        @foreach ($statuses as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach
                    </select>
                    <input wire:model="reported_at" type="date" class="input" aria-label="Tanggal laporan">
                </div>
                @error('status')<p class="field-error">{{ $message }}</p>@enderror
                @error('reported_at')<p class="field-error">{{ $message }}</p>@enderror
                <input wire:model="note" class="input" placeholder="Catatan (opsional)" maxlength="500">
                @error('note')<p class="field-error">{{ $message }}</p>@enderror
                <button class="btn-primary w-full">Simpan</button>
            </form>
            <div class="card overflow-x-auto lg:col-span-2">
                <table class="w-full text-left text-sm">
                    <thead class="text-xs uppercase text-slate-500"><tr><th class="py-2">Tanggal</th><th>Pesanan</th><th>Program</th><th>Komisi</th><th>Status</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($conversions as $c)
                            <tr wire:key="c-{{ $c->id }}">
                                <td class="py-2">{{ $c->reported_at->format('d/m/Y') }}</td>
                                <td class="font-mono text-xs">{{ $c->order_reference }}</td>
                                <td>{{ $c->program->name }}</td>
                                <td class="font-semibold">{{ \App\Support\Money::idr($c->commission) }}</td>
                                <td>
                                    <select wire:change="setConversionStatus('{{ $c->id }}', $event.target.value)" class="input py-1 text-xs" aria-label="Status komisi">
                                        @foreach ($statuses as $s)<option value="{{ $s->value }}" @selected($c->status === $s)>{{ $s->label() }}</option>@endforeach
                                    </select>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-6 text-center text-slate-500">Belum ada komisi yang dicatat.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="mt-4">{{ $conversions->links() }}</div>
            </div>
        </div>
    @endif
</div>
