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
            <a href="{{ route('home') }}" class="hover:underline">Beranda</a> / <span>{{ $category->name }}</span>
        </nav>
        <h1 class="mt-2 text-3xl font-extrabold text-navy">{{ $category->name }}</h1>
        @if ($category->description)
            <p class="mt-2 max-w-2xl text-slate-600">{{ $category->description }}</p>
        @endif

        @if ($articles->isNotEmpty())
            <h2 class="mt-10 text-xl font-bold text-navy">Panduan {{ $category->name }}</h2>
            <div class="mt-4 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($articles as $article)<x-article-card :article="$article" />@endforeach
            </div>
            <h2 class="mt-10 text-xl font-bold text-navy">Produk</h2>
        @endif

        @if ($products->isEmpty())
            <p class="mt-8 text-slate-500">Belum ada produk di kategori ini.</p>
        @else
            <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($products as $product)
                    <x-product-card :product="$product" />
                @endforeach
            </div>
            <div class="mt-8">{{ $products->links() }}</div>
        @endif
    </div>
</x-layouts.public>
