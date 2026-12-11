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
            <form action="{{ route('compare') }}" method="get" x-data="{ n: 0 }">
                <div class="mt-8 grid grid-cols-2 gap-3 sm:gap-6 lg:grid-cols-4">
                    @foreach ($products as $product)
                        <div class="flex flex-col gap-2">
                            <x-product-card :product="$product" />
                            <label class="flex items-center gap-2 text-sm text-slate-600">
                                <input type="checkbox" name="p[]" value="{{ $product->slug }}"
                                    @change="n += $event.target.checked ? 1 : -1"
                                    :disabled="n >= {{ \App\Http\Controllers\Public\CompareController::MAX }} && ! $el.checked"> Bandingkan
                            </label>
                        </div>
                    @endforeach
                </div>
                <div class="sticky bottom-4 mt-6 flex justify-center" x-show="n >= 2" x-cloak>
                    <button class="btn-primary shadow-lg">Bandingkan <span x-text="n"></span> produk</button>
                </div>
            </form>
            <div class="mt-8">{{ $products->links() }}</div>
        @endif
    </div>
</x-layouts.public>
