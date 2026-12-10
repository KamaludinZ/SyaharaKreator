<div class="space-y-6">
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($stats as $label => $value)
            <div class="card">
                <p class="text-sm text-slate-500">{{ $label }}</p>
                <p class="mt-1 text-3xl font-bold text-navy">{{ number_format($value, 0, ',', '.') }}</p>
            </div>
        @endforeach
    </div>
    <p class="text-sm text-slate-600">Biaya AI bulan ini: <strong>{{ \App\Support\Money::idr($aiSpent) }}</strong> dari batas {{ \App\Support\Money::idr($aiLimit) }}.
        <a href="{{ route('studio.ai') }}" wire:navigate class="text-navy underline">Buka AI Creator Studio</a></p>
    <p class="text-xs text-slate-500">Klik affiliate adalah jumlah orang yang membuka tautan toko, bukan jumlah pembelian. Komisi asli hanya bisa dilihat di laporan resmi program affiliate.</p>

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
