<x-layouts.public>
    <x-slot:head>
        <script type="application/ld+json">{!! json_encode([
            '@context' => 'https://schema.org',
            '@graph' => [
                ['@type' => 'Organization', '@id' => route('home').'#organisasi', 'name' => config('app.name'), 'url' => route('home'),
                    'logo' => asset('images/syahara-maskot-320.webp')],
                ['@type' => 'WebSite', '@id' => route('home').'#situs', 'name' => config('app.name'), 'url' => route('home'),
                    'inLanguage' => 'id-ID', 'publisher' => ['@id' => route('home').'#organisasi']],
            ],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    </x-slot:head>
    <section class="relative overflow-hidden border-b-2 border-ink bg-paper">
        <div class="mx-auto grid max-w-6xl items-center gap-6 px-4 pt-10 pb-12 md:grid-cols-[1.15fr_1fr] md:gap-10 md:py-16">
            <div class="relative z-10 order-2 md:order-1">
                <p class="inline-flex flex-wrap items-center gap-x-2 rounded-full border-2 border-ink bg-white px-3 py-1 text-xs font-bold text-ink shadow-[2px_2px_0_var(--color-ink)]">
                    Promosi <span class="h-1.5 w-1.5 rounded-full bg-brand-orange"></span> Review <span class="h-1.5 w-1.5 rounded-full bg-brand-orange"></span> Tips &amp; Trik
                </p>
                <h1 class="display mt-5 text-[2.5rem] leading-[1.02] text-ink md:text-6xl">
                    Temukan produk yang <span class="marker">tepat</span> sebelum Anda membeli.
                </h1>
                <p class="mt-5 max-w-xl text-base leading-relaxed text-slate-700 md:text-lg">
                    Rekomendasi, perbandingan, dan informasi produk yang disusun dari sumber yang jelas — bukan klaim kosong.
                </p>
                <div class="mt-7 flex flex-wrap gap-3">
                    <a href="#rekomendasi" class="btn-orange px-5 py-3 text-base">Lihat rekomendasi</a>
                    <a href="#kategori" class="btn-outline-ink px-5 py-3 text-base">Jelajahi kategori</a>
                </div>
                <ul class="mt-8 grid max-w-xl gap-2 text-sm text-slate-700 sm:grid-cols-3">
                    <li class="flex items-start gap-2"><x-check-dot /> Harga selalu dengan sumber &amp; tanggal cek</li>
                    <li class="flex items-start gap-2"><x-check-dot /> Tautan affiliate diberi tanda jelas</li>
                    <li class="flex items-start gap-2"><x-check-dot /> Tanpa rating atau ulasan karangan</li>
                </ul>
            </div>
            <div class="relative order-1 mx-auto w-44 sm:w-64 md:order-2 md:w-full md:max-w-md">
                <div class="rays absolute -inset-[30%] motion-safe:animate-[spin_90s_linear_infinite]" aria-hidden="true"></div>
                <img src="{{ asset('images/syahara-maskot-640.webp') }}"
                    srcset="{{ asset('images/syahara-maskot-320.webp') }} 320w, {{ asset('images/syahara-maskot-640.webp') }} 640w"
                    sizes="(min-width: 768px) 448px, 288px" width="640" height="640" fetchpriority="high"
                    alt="Maskot SYAHARA KREATOR" class="relative w-full drop-shadow-[0_10px_0_rgb(21_24_29/0.08)]">
            </div>
        </div>
    </section>

    <section id="kategori" class="mx-auto max-w-6xl px-4 pt-14">
        <p class="eyebrow">Pilih topik</p>
        <h2 class="display mt-2 text-3xl text-ink">Kategori</h2>
        @if ($categories->isEmpty())
            <p class="mt-4 text-slate-500">Kategori akan segera hadir.</p>
        @else
            <div x-data="{ semua: false }">
            <div class="mt-6 grid grid-cols-2 gap-3 md:grid-cols-4 md:gap-4">
                @foreach ($categories as $category)
                    <a href="{{ route('category.show', $category->slug) }}" @if ($loop->index >= 8) x-show="semua" x-cloak @endif class="group relative rounded-2xl border-2 border-ink/10 bg-paper p-4 transition hover:border-ink hover:bg-sun-100">
                        <p class="font-bold text-ink">{{ $category->name }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $category->published_products_count }} produk</p>
                    </a>
                @endforeach
            </div>
            @if ($categories->count() > 8)
                <button type="button" x-show="!semua" @click="semua = true" class="btn-outline-ink mt-5 w-full sm:w-auto">
                    Tampilkan semua kategori ({{ $categories->count() }})
                </button>
            @endif
            </div>
        @endif
    </section>

    @if ($articles->isNotEmpty())
        <section id="panduan" class="mx-auto max-w-6xl px-4 pt-14">
            <div class="flex items-end justify-between gap-4">
                <div><p class="eyebrow">Baca dulu</p><h2 class="display mt-2 text-3xl text-ink">Panduan &amp; artikel terbaru</h2></div>
                <a href="{{ route('article.index') }}" class="shrink-0 text-sm font-bold text-ink underline decoration-brand-orange decoration-2 underline-offset-4 hover:text-brand-orange">Semua artikel →</a>
            </div>
            <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($articles as $article)
                    <x-article-card :article="$article" />
                @endforeach
            </div>
        </section>
    @endif

    <section id="rekomendasi" class="mx-auto max-w-6xl px-4 pt-14">
        <p class="eyebrow">Rekomendasi</p>
        <h2 class="display mt-2 text-3xl text-ink">Produk terbaru</h2>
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
