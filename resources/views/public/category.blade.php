<x-layouts.public :title="$category->name" :description="$category->description ?: 'Rekomendasi dan informasi produk kategori '.$category->name.'.'"
    :canonical="route('category.show', $category->slug)">
    <x-slot:head>
        <script type="application/ld+json">{!! json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => route('home')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => $category->name, 'item' => route('category.show', $category->slug)],
            ],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    </x-slot:head>

    <div class="mx-auto max-w-6xl px-4 py-10">
        <nav class="text-sm text-slate-500" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-brand-orange">Beranda</a> / <span>{{ $category->name }}</span>
        </nav>
        <h1 class="mt-2 display text-4xl leading-[1.05] text-ink md:text-5xl">{{ $category->name }}</h1>
        @if ($category->description)
            <p class="mt-2 max-w-2xl text-slate-600">{{ $category->description }}</p>
        @endif

        @if ($articles->isNotEmpty())
            <h2 class="mt-10 display text-2xl text-ink">Panduan {{ $category->name }}</h2>
            <div class="mt-4 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($articles as $article)<x-article-card :article="$article" />@endforeach
            </div>
            <h2 class="mt-10 display text-2xl text-ink">Produk</h2>
        @endif

        @if ($products->isEmpty())
            <p class="mt-8 text-slate-500">Belum ada produk di kategori ini.</p>
        @else
            @php $max = \App\Http\Controllers\Public\CompareController::MAX; @endphp
            <form action="{{ route('compare') }}" method="get" x-data="{ n: 0 }" @reset="n = 0">
                <div class="mt-8 grid grid-cols-2 gap-3 sm:gap-6 lg:grid-cols-4">
                    @foreach ($products as $product)
                        <div class="flex flex-col gap-2">
                            <x-product-card :product="$product" />
                            <label class="flex cursor-pointer items-center justify-center gap-2 rounded-xl border-2 border-dashed border-ink/40 px-3 py-2 text-sm font-semibold text-slate-600 transition hover:border-ink has-checked:border-solid has-checked:border-ink has-checked:bg-sun-100 has-checked:text-ink has-disabled:cursor-not-allowed has-disabled:opacity-50">
                                <input type="checkbox" name="p[]" value="{{ $product->slug }}" class="h-4 w-4 accent-ink"
                                    @change="n += $event.target.checked ? 1 : -1"
                                    :disabled="n >= {{ $max }} && ! $el.checked"> Bandingkan
                            </label>
                        </div>
                    @endforeach
                </div>
                <div class="sticky bottom-4 z-30 mt-6 flex justify-center" x-show="n >= 1" x-cloak x-transition>
                    <div class="flex items-center gap-2 rounded-full border-2 border-ink bg-white p-1.5 pl-4 shadow-[4px_4px_0_var(--color-ink)]">
                        <span class="text-sm font-semibold text-ink" aria-live="polite">
                            <span x-text="n"></span>/{{ $max }} dipilih<span x-show="n < 2" class="text-slate-500"> · pilih 1 lagi</span><span x-show="n >= {{ $max }}" class="text-slate-500"> · sudah maksimal</span>
                        </span>
                        <button type="reset" class="rounded-full px-2 py-1 text-xs font-semibold text-slate-500 hover:text-ink">Batal</button>
                        <button class="btn-orange rounded-full px-4 py-2 text-sm" :disabled="n < 2" :class="n < 2 && 'opacity-50 pointer-events-none'">Bandingkan</button>
                    </div>
                </div>
            </form>
            <p class="mt-3 text-xs text-slate-500">Centang 2–{{ $max }} produk di halaman ini untuk membandingkannya.</p>
            <div class="mt-8">{{ $products->links() }}</div>
        @endif
    </div>
</x-layouts.public>
