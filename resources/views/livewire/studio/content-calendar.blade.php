<div class="space-y-6">
    <div class="flex flex-wrap items-center gap-3">
        <button wire:click="shift(-1)" class="btn-ghost" aria-label="Bulan sebelumnya">‹</button>
        <h2 class="min-w-40 text-center text-lg font-bold text-navy">{{ $start->translatedFormat('F Y') }}</h2>
        <button wire:click="shift(1)" class="btn-ghost" aria-label="Bulan berikutnya">›</button>
        <label class="ml-auto flex items-center gap-2 text-sm"><input type="checkbox" wire:model.live="mine"> Hanya tugas saya</label>
    </div>

    @if ($overdue->isNotEmpty())
        <div class="card border-amber-200">
            <h3 class="font-semibold text-navy">Lewat rencana</h3>
            <ul class="mt-2 divide-y divide-slate-100 text-sm">
                @foreach ($overdue as $a)
                    <li class="flex flex-wrap justify-between gap-2 py-2" wire:key="o-{{ $a->id }}">
                        <a href="{{ route('studio.articles.edit', $a) }}" wire:navigate class="font-medium text-navy hover:underline">{{ $a->title }}</a>
                        <span class="text-xs text-amber-700">rencana {{ $a->planned_at->translatedFormat('j M Y') }} · {{ $a->status->label() }} · {{ $a->assignee?->name ?? 'belum ada PJ' }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card">
        @forelse ($days as $date => $items)
            <div class="border-b border-slate-100 py-3 last:border-0" wire:key="d-{{ $date }}">
                <p class="text-sm font-semibold text-slate-600">{{ \Illuminate\Support\Carbon::parse($date)->translatedFormat('l, j F') }}</p>
                <ul class="mt-1 space-y-1 text-sm">
                    @foreach ($items as $item)
                        <li class="flex flex-wrap items-center gap-2">
                            <span @class(['badge', 'bg-sky-100 text-sky-800' => $item['kind'] === 'rencana', 'bg-amber-100 text-amber-800' => $item['kind'] === 'terjadwal', 'bg-green-100 text-green-800' => $item['kind'] === 'terbit'])>{{ ucfirst($item['kind']) }}</span>
                            <a href="{{ route('studio.articles.edit', $item['article']) }}" wire:navigate class="hover:underline">{{ $item['article']->title }}</a>
                            <span class="text-xs text-slate-500">{{ $item['article']->assignee?->name }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @empty
            <p class="py-6 text-center text-sm text-slate-500">Belum ada rencana atau artikel terbit di bulan ini.</p>
        @endforelse
    </div>
    <p class="text-xs text-slate-500">{{ $unplanned }} draf/review belum punya rencana tayang. Atur tanggal rencana & penanggung jawab di halaman edit artikel.</p>
</div>
