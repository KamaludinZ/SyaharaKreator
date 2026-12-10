<x-layouts.public :title="$product->name" :description="$product->summary ?: 'Informasi dan spesifikasi '.$product->name.'.'"
    :canonical="route('product.show', $product->slug)" og-type="product" :og-image="$product->image_url">
    <x-slot:head>
        <script type="application/ld+json">{!! json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_values(array_filter([
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => route('home')],
                $product->category ? ['@type' => 'ListItem', 'position' => 2, 'name' => $product->category->name, 'item' => route('category.show', $product->category->slug)] : null,
                ['@type' => 'ListItem', 'position' => $product->category ? 3 : 2, 'name' => $product->name, 'item' => route('product.show', $product->slug)],
            ])),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    </x-slot:head>

    <div class="mx-auto max-w-6xl px-4 py-10">
        <nav class="text-sm text-slate-500" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:underline">Beranda</a>
            @if ($product->category)
                / <a href="{{ route('category.show', $product->category->slug) }}" class="hover:underline">{{ $product->category->name }}</a>
            @endif
            / <span>{{ $product->name }}</span>
        </nav>

        <div class="mt-6 grid gap-10 md:grid-cols-2">
            <div class="aspect-square overflow-hidden rounded-2xl bg-surface">
                @if ($product->image_url)
                    <img src="{{ $product->image_url }}" alt="{{ $product->name }}" width="600" height="600" class="h-full w-full object-cover">
                @else
                    <div class="grid h-full place-items-center text-slate-400">Belum ada gambar</div>
                @endif
            </div>

            <div>
                @if ($product->brand)
                    <p class="text-sm font-semibold uppercase tracking-wide text-brand-green">{{ $product->brand->name }}</p>
                @endif
                <h1 class="mt-1 text-3xl font-extrabold text-navy">{{ $product->name }}</h1>
                @if ($product->summary)
                    <p class="mt-3 text-slate-600">{{ $product->summary }}</p>
                @endif

                @if ($product->latestPrice)
                    <div class="mt-6 rounded-xl bg-surface p-4">
                        <p class="text-2xl font-bold text-navy">{{ $product->latestPrice->formatted() }}</p>
                        <p class="mt-1 text-xs text-slate-500">
                            Harga dicek {{ $product->latestPrice->checked_at->translatedFormat('j F Y') }}
                            dari {{ $product->latestPrice->source }}. Harga dapat berubah.
                        </p>
                    </div>
                @endif

                @if ($product->activeAffiliateLinks->isNotEmpty())
                    <div class="mt-6 space-y-3">
                        @foreach ($product->activeAffiliateLinks as $link)
                            <a href="{{ route('affiliate.go', $link) }}" rel="sponsored nofollow noopener" target="_blank" class="btn-orange w-full py-3 text-base">
                                {{ $link->label ?: 'Lihat di '.$link->program->name }}
                            </a>
                        @endforeach
                        <x-affiliate-disclosure />
                    </div>
                @endif
            </div>
        </div>

        @if ($product->attributes->isNotEmpty())
            <section class="mt-12">
                <h2 class="text-xl font-bold text-navy">Spesifikasi</h2>
                <dl class="mt-4 divide-y divide-slate-200 overflow-hidden rounded-xl border border-slate-200">
                    @foreach ($product->attributes as $attribute)
                        <div class="grid grid-cols-3 gap-4 px-4 py-3 text-sm odd:bg-surface">
                            <dt class="font-medium text-slate-600">{{ $attribute->attribute_name }}</dt>
                            <dd class="col-span-2">{{ $attribute->attribute_value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>
        @endif

        @if ($product->description)
            <section class="mt-12 max-w-3xl">
                <h2 class="text-xl font-bold text-navy">Tentang produk ini</h2>
                <div class="mt-4 space-y-4 leading-relaxed text-slate-700">{!! nl2br(e($product->description)) !!}</div>
            </section>
        @endif
    </div>
</x-layouts.public>
