<div class="space-y-6">
    <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        @foreach ($stats as $label => $value)
            <div class="card">
                <p class="text-sm text-slate-500">{{ $label }}</p>
                <p class="mt-1 text-2xl font-bold text-navy sm:text-3xl">{{ number_format($value, 0, ',', '.') }}</p>
            </div>
        @endforeach
    </div>
    <p class="text-sm text-slate-600">Biaya AI bulan ini: <strong>{{ \App\Support\Money::idr($aiSpent) }}</strong> dari batas {{ \App\Support\Money::idr($aiLimit) }}.
        <a href="{{ route('studio.ai') }}" wire:navigate class="text-navy underline">Buka AI Creator Studio</a></p>
    <p class="text-xs text-slate-500">Klik affiliate adalah jumlah orang yang membuka tautan toko, bukan jumlah pembelian. Komisi asli hanya bisa dilihat di laporan resmi program affiliate.</p>

    @if ($staleArticles->isNotEmpty())
        <div class="card border-amber-200">
            <h2 class="font-semibold text-navy">Konten perlu diperbarui</h2>
            <p class="text-xs text-slate-500">Artikel terbit yang lama tidak diubah, atau harga produknya sudah lama tidak dicek. Gunakan "Content Refresh" di AI Creator Studio untuk saran pembaruan.</p>
            <ul class="mt-3 divide-y divide-slate-100 text-sm">
                @foreach ($staleArticles as $row)
                    <li class="py-2" wire:key="s-{{ $row['article']->id }}">
                        <a href="{{ route('studio.articles.edit', $row['article']) }}" wire:navigate class="font-medium text-navy hover:underline">{{ $row['article']->title }}</a>
                        <span class="block text-xs text-amber-700">{{ implode(' · ', $row['reasons']) }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-navy">Produk terakhir diubah</h2>
            @can('manage-catalog')
                <a href="{{ route('studio.products.create') }}" wire:navigate class="btn-green py-1.5">+ Produk baru</a>
            @endcan
        </div>
        <ul class="mt-4 divide-y divide-slate-100">
            @forelse ($recentProducts as $product)
                <li class="flex items-center justify-between py-2 text-sm">
                    @can('manage-catalog')
                        <a href="{{ route('studio.products.edit', $product) }}" wire:navigate class="hover:text-navy">{{ $product->name }}</a>
                    @else
                        <span>{{ $product->name }}</span>
                    @endcan
                    <span class="badge {{ $product->status->badgeClass() }}">{{ $product->status->label() }}</span>
                </li>
            @empty
                <li class="py-2 text-sm text-slate-500">Belum ada produk. Mulai dengan membuat kategori, lalu tambahkan produk pertama.</li>
            @endforelse
        </ul>
    </div>
</div>
