<div class="space-y-4">
    <div class="flex flex-wrap items-end gap-3">
        <div class="min-w-48 flex-1">
            <label class="label" for="search">Cari</label>
            <input id="search" wire:model.live.debounce.400ms="search" class="input" placeholder="Nama produk...">
        </div>
        <div>
            <label class="label" for="status">Status</label>
            <select id="status" wire:model.live="status" class="input">
                <option value="">Semua</option>
                @foreach ($statuses as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach
            </select>
        </div>
        <div>
            <label class="label" for="category">Kategori</label>
            <select id="category" wire:model.live="category" class="input">
                <option value="">Semua</option>
                @foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
            </select>
        </div>
        <a href="{{ route('studio.products.create') }}" wire:navigate class="btn-green">+ Produk baru</a>
    </div>

    <div class="card overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="text-xs uppercase text-slate-500">
                <tr><th class="py-2">Produk</th><th>Kategori</th><th>Harga terakhir</th><th>Link</th><th>Status</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($products as $product)
                    <tr wire:key="p-{{ $product->id }}">
                        <td class="py-2">
                            <a href="{{ route('studio.products.edit', $product) }}" wire:navigate class="font-medium text-navy hover:underline">{{ $product->name }}</a>
                            <div class="text-xs text-slate-400">{{ $product->brand?->name }}</div>
                        </td>
                        <td>{{ $product->category?->name ?? '—' }}</td>
                        <td>
                            @if ($product->latestPrice)
                                {{ $product->latestPrice->formatted() }}
                                <div class="text-xs text-slate-400">{{ $product->latestPrice->checked_at->timezone(config('syahara.timezone'))->format('d/m/Y') }}</div>
                            @else <span class="text-slate-400">—</span> @endif
                        </td>
                        <td>{{ $product->affiliate_links_count }}</td>
                        <td><span class="badge {{ $product->status->badgeClass() }}">{{ $product->status->label() }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-6 text-center text-slate-500">Tidak ada produk.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="mt-4">{{ $products->links() }}</div>
    </div>
</div>
