<div class="space-y-6">
    <section class="relative overflow-hidden rounded-2xl border-2 border-ink bg-paper p-5 shadow-[4px_4px_0_var(--color-ink)] sm:p-6">
        <div class="rays pointer-events-none absolute -top-24 -right-16 h-72 w-72" aria-hidden="true"></div>
        <div class="relative flex items-center gap-4 sm:gap-6">
            <img src="{{ asset('images/syahara-maskot-320.webp') }}" alt="" width="96" height="96" class="h-16 w-16 shrink-0 sm:h-24 sm:w-24">
            <div class="min-w-0">
                <p class="eyebrow">Selamat datang</p>
                <h2 class="display mt-1 text-2xl text-ink sm:text-3xl">Halo, {{ \Illuminate\Support\Str::of(auth()->user()->name)->explode(' ')->first() }}!</h2>
                <p class="mt-1 text-sm text-slate-600">Biaya AI bulan ini: <strong class="text-ink">{{ \App\Support\Money::idr($aiSpent) }}</strong> dari batas {{ \App\Support\Money::idr($aiLimit) }}.
                    <a href="{{ route('studio.ai') }}" wire:navigate class="font-semibold text-ink underline decoration-brand-orange decoration-2 underline-offset-2 hover:text-brand-orange">Buka AI Creator Studio</a></p>
            </div>
        </div>
    </section>

    <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        @foreach ($stats as $label => $value)
            @php($accent = ['bg-brand-orange', 'bg-sun', 'bg-brand-green', 'bg-ink'][$loop->index % 4])
            <div class="card relative overflow-hidden">
                <span class="absolute inset-x-0 top-0 h-1 {{ $accent }}" aria-hidden="true"></span>
                <p class="text-sm font-medium text-slate-500">{{ $label }}</p>
                <p class="display mt-1 text-2xl text-ink sm:text-3xl">{{ number_format($value, 0, ',', '.') }}</p>
            </div>
        @endforeach
    </div>
    <p class="text-xs text-slate-500">Klik affiliate adalah jumlah orang yang membuka tautan toko, bukan jumlah pembelian. Komisi asli hanya bisa dilihat di laporan resmi program affiliate.</p>

    @if ($staleArticles->isNotEmpty())
        <div class="card border-amber-200">
            <h2 class="font-bold text-ink">Konten perlu diperbarui</h2>
            <p class="text-xs text-slate-500">Artikel terbit yang lama tidak diubah, atau harga produknya sudah lama tidak dicek. Gunakan "Content Refresh" di AI Creator Studio untuk saran pembaruan.</p>
            <ul class="mt-3 divide-y divide-slate-100 text-sm">
                @foreach ($staleArticles as $row)
                    <li class="py-2" wire:key="s-{{ $row['article']->id }}">
                        <a href="{{ route('studio.articles.edit', $row['article']) }}" wire:navigate class="font-medium text-ink hover:underline">{{ $row['article']->title }}</a>
                        <span class="block text-xs text-amber-700">{{ implode(' · ', $row['reasons']) }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card">
        <div class="flex items-center justify-between">
            <h2 class="font-bold text-ink">Produk terakhir diubah</h2>
            @can('manage-catalog')
                <a href="{{ route('studio.products.create') }}" wire:navigate class="btn-green py-1.5">+ Produk baru</a>
            @endcan
        </div>
        <ul class="mt-4 divide-y divide-slate-100">
            @forelse ($recentProducts as $product)
                <li class="flex items-center justify-between py-2 text-sm">
                    @can('manage-catalog')
                        <a href="{{ route('studio.products.edit', $product) }}" wire:navigate class="hover:text-ink">{{ $product->name }}</a>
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
