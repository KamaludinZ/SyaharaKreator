@php($category = $product->publicCategory())
<x-layouts.public :title="$product->name" :description="$product->summary ?: 'Informasi dan spesifikasi '.$product->name.'.'"
    :canonical="route('product.show', $product->slug)" og-type="product" :og-image="$product->image_url ?: route('og.product', $product->slug)">
    <x-slot:head>
        @php($price = $product->latestPrice)
        {{-- Data terstruktur produk: hanya data nyata dari katalog (tanpa rating/ulasan karangan). --}}
        <script type="application/ld+json">{!! json_encode(array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->name,
            'description' => $product->summary,
            'image' => $product->image_url ?: route('og.product', $product->slug),
            'brand' => $product->brand ? ['@type' => 'Brand', 'name' => $product->brand->name] : null,
            'category' => $category?->name,
            'url' => route('product.show', $product->slug),
            'offers' => $price ? [
                '@type' => 'Offer',
                'price' => number_format((float) $price->price, 0, '.', ''),
                'priceCurrency' => $price->currency ?? 'IDR',
                'url' => route('product.show', $product->slug),
            ] : null,
        ]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
        <script type="application/ld+json">{!! json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_values(array_filter([
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => route('home')],
                $category ? ['@type' => 'ListItem', 'position' => 2, 'name' => $category->name, 'item' => route('category.show', $category->slug)] : null,
                ['@type' => 'ListItem', 'position' => $category ? 3 : 2, 'name' => $product->name, 'item' => route('product.show', $product->slug)],
            ])),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    </x-slot:head>

    <div class="mx-auto max-w-6xl px-4 py-10">
        <nav class="text-sm text-slate-500" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-brand-orange">Beranda</a>
            @if ($category)
                / <a href="{{ route('category.show', $category->slug) }}" class="hover:text-brand-orange">{{ $category->name }}</a>
            @endif
            / <span>{{ $product->name }}</span>
        </nav>

        <div class="mt-6 grid gap-6 md:grid-cols-2 md:gap-10">
            <div @class(['overflow-hidden rounded-2xl border-2 border-ink bg-white shadow-[5px_5px_0_var(--color-ink)]', 'aspect-square' => $product->image_url, 'h-32 md:aspect-square md:h-auto' => ! $product->image_url])>
                @if ($product->image_url)
                    <img src="{{ $product->image_url }}" alt="{{ $product->name }}" width="600" height="600" class="h-full w-full object-cover">
                @else
                    <div class="bg-kawung-light grid h-full place-items-center">
                        <span class="flex flex-col items-center gap-2 text-sm font-semibold text-slate-400"><x-logo-mark class="h-10 w-10 opacity-30 grayscale" /> Belum ada gambar</span>
                    </div>
                @endif
            </div>

            <div>
                @if ($product->brand)
                    <p class="text-sm font-bold tracking-wide text-brand-orange uppercase">{{ $product->brand->name }}</p>
                @endif
                <h1 class="mt-1 display text-4xl leading-[1.05] text-ink md:text-5xl">{{ $product->name }}</h1>
                @if ($product->summary)
                    <p class="mt-3 text-slate-600">{{ $product->summary }}</p>
                @endif

                @if ($product->latestPrice)
                    {{-- "Nota harga": harga selalu tampil bersama sumber dan tanggal cek. --}}
                    <div class="edge-receipt mt-6 bg-paper px-5 pt-4">
                        <div class="flex items-center justify-between text-[11px] font-bold tracking-[0.14em] text-slate-500 uppercase">
                            <span>Nota harga</span><span class="stamp normal-case tracking-normal">✓ sudah dicek</span>
                        </div>
                        <p class="display mt-2 text-4xl text-ink">{{ $product->latestPrice->formatted() }}</p>
                        <p class="rule-dashed mt-3 pt-3 text-xs leading-relaxed text-slate-600">
                            Harga dicek {{ $product->latestPrice->checked_at->timezone(config('syahara.timezone'))->translatedFormat('j F Y') }}
                            dari {{ $product->latestPrice->source }}. Harga dapat berubah.
                        </p>
                    </div>
                @endif

                @if ($links->isNotEmpty())
                    <div class="mt-6 space-y-3">
                        @foreach ($links as $link)
                            <a href="{{ route('affiliate.go', $link) }}" rel="sponsored nofollow noopener" target="_blank" class="btn-orange w-full py-3 text-base">
                                {{ $link->label ?: 'Lihat di '.$link->program->name }}
                            </a>
                        @endforeach
                        <x-affiliate-disclosure />
                    </div>
                @endif
                <x-share-buttons :url="route('product.show', $product->slug)" :title="$product->name" class="mt-6" />
            </div>
        </div>

        @if ($product->attributes->isNotEmpty())
            <section class="mt-12">
                <h2 class="display text-2xl text-ink">Spesifikasi</h2>
                <dl class="mt-4 divide-y divide-dashed divide-slate-300 overflow-hidden rounded-2xl border-2 border-ink">
                    @foreach ($product->attributes as $attribute)
                        <div class="grid grid-cols-3 gap-4 px-4 py-3 text-sm odd:bg-paper">
                            <dt class="font-medium text-slate-600">{{ $attribute->attribute_name }}</dt>
                            <dd class="col-span-2">{{ $attribute->attribute_value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>
        @endif

        @if ($product->description)
            <section class="mt-12 max-w-3xl">
                <h2 class="display text-2xl text-ink">Tentang produk ini</h2>
                <div class="mt-4 space-y-4 leading-relaxed text-slate-700">{!! nl2br(e($product->description)) !!}</div>
            </section>
        @endif
    </div>
</x-layouts.public>
