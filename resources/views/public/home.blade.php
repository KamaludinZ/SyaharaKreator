<x-layouts.public>
    <section class="bg-gradient-to-br from-navy to-navy-700 text-white">
        <div class="mx-auto max-w-6xl px-4 py-16 md:py-20">
            <p class="text-sm font-semibold uppercase tracking-widest text-brand-orange">Panduan belanja yang jujur</p>
            <h1 class="mt-3 max-w-2xl text-3xl font-extrabold leading-tight md:text-5xl">
                Temukan produk yang tepat sebelum Anda membeli.
            </h1>
            <p class="mt-4 max-w-xl text-slate-200">
                Rekomendasi, perbandingan, dan informasi produk yang disusun dari sumber yang jelas — bukan klaim kosong.
            </p>
            <div class="mt-8 flex flex-wrap gap-3">
                <a href="#rekomendasi" class="btn-green">Lihat rekomendasi</a>
                <a href="#kategori" class="btn border border-white/40 text-white hover:bg-white/10">Jelajahi kategori</a>
            </div>
        </div>
    </section>

    <section id="kategori" class="mx-auto max-w-6xl px-4 pt-12">
        <h2 class="text-2xl font-bold text-navy">Kategori</h2>
        @if ($categories->isEmpty())
            <p class="mt-4 text-slate-500">Kategori akan segera hadir.</p>
        @else
            <div x-data="{ semua: false }">
            <div class="mt-6 grid grid-cols-2 gap-3 md:grid-cols-4 md:gap-4">
                @foreach ($categories as $category)
                    <a href="{{ route('category.show', $category->slug) }}" @if ($loop->index >= 8) x-show="semua" x-cloak @endif class="rounded-xl border border-slate-200 bg-surface p-4 transition hover:border-navy">
                        <p class="font-semibold text-navy">{{ $category->name }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $category->published_products_count }} produk</p>
                    </a>
                @endforeach
            </div>
            @if ($categories->count() > 8)
                <button type="button" x-show="!semua" @click="semua = true" class="btn-ghost mt-4 w-full sm:w-auto">
                    Tampilkan semua kategori ({{ $categories->count() }})
                </button>
            @endif
            </div>
        @endif
    </section>

    @if ($articles->isNotEmpty())
        <section id="panduan" class="mx-auto max-w-6xl px-4 pt-12">
            <div class="flex items-end justify-between">
                <h2 class="text-2xl font-bold text-navy">Panduan &amp; artikel terbaru</h2>
                <a href="{{ route('article.index') }}" class="text-sm font-semibold text-navy hover:underline">Semua artikel →</a>
            </div>
            <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($articles as $article)
                    <x-article-card :article="$article" />
                @endforeach
            </div>
        </section>
    @endif

    <section id="rekomendasi" class="mx-auto max-w-6xl px-4 pt-12">
        <h2 class="text-2xl font-bold text-navy">Produk terbaru</h2>
        @if ($products->isEmpty())
            <p class="mt-4 text-slate-500">Belum ada produk yang diterbitkan.</p>
        @else
            <div class="mt-6 grid grid-cols-2 gap-3 sm:gap-6 lg:grid-cols-4">
                @foreach ($products as $product)
                    <x-product-card :product="$product" />
                @endforeach
            </div>
        @endif
    </section>
</x-layouts.public>
