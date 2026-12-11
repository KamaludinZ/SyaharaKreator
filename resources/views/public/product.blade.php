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

        @if ($similar->isNotEmpty())
            <section class="mt-12" id="bandingkan">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <p class="eyebrow">Masih ragu?</p>
                        <h2 class="mt-1 display text-2xl text-ink">Bandingkan dengan produk serupa</h2>
                    </div>
                    @if ($product->publicCategory())
                        <a href="{{ route('category.show', $product->publicCategory()->slug) }}" class="text-sm font-semibold text-ink underline decoration-brand-orange decoration-2 underline-offset-4 hover:text-brand-orange">Lihat semua {{ $product->publicCategory()->name }} →</a>
                    @endif
                </div>
                <form action="{{ route('compare') }}" method="get" class="mt-4" x-data="{ n: {{ $similar->count() }} }">
                    <input type="hidden" name="p[]" value="{{ $product->slug }}">
                    <ul class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <li class="flex items-center gap-3 rounded-xl border-2 border-ink bg-sun-100 p-3">
                            <span class="grid h-5 w-5 shrink-0 place-items-center rounded-full bg-ink text-[10px] text-white" aria-hidden="true">✓</span>
                            <div class="min-w-0">
                                <p class="text-[11px] font-bold tracking-wide text-brand-orange uppercase">Sedang dilihat</p>
                                <p class="line-clamp-2 text-sm leading-snug font-bold text-ink">{{ $product->name }}</p>
                                @if ($product->latestPrice)<p class="text-xs text-slate-600">{{ $product->latestPrice->formatted() }}</p>@endif
                            </div>
                        </li>
                        @foreach ($similar as $s)
                            <li>
                                <label class="flex h-full cursor-pointer items-center gap-3 rounded-xl border-2 border-dashed border-ink/40 bg-white p-3 transition hover:border-ink has-checked:border-solid has-checked:border-ink">
                                    <input type="checkbox" name="p[]" value="{{ $s->slug }}" checked class="h-5 w-5 shrink-0 accent-ink"
                                        @change="n += $event.target.checked ? 1 : -1">
                                    <span class="min-w-0">
                                        @if ($s->brand)<span class="block text-[11px] font-bold tracking-wide text-slate-500 uppercase">{{ $s->brand->name }}</span>@endif
                                        <span class="line-clamp-2 text-sm leading-snug font-bold text-ink">{{ $s->name }}</span>
                                        @if ($s->latestPrice)
                                            <span class="block text-xs text-slate-600">{{ $s->latestPrice->formatted() }} · dicek {{ $s->latestPrice->checked_at->timezone(config('syahara.timezone'))->translatedFormat('j M Y') }}</span>
                                        @endif
                                    </span>
                                </label>
                            </li>
                        @endforeach
                    </ul>
                    <div class="mt-4 flex flex-wrap items-center gap-3">
                        <button class="btn-primary" :disabled="n < 1" :class="n < 1 && 'opacity-50 pointer-events-none'">
                            <span x-text="'Bandingkan ' + (n + 1) + ' produk'">Bandingkan {{ $similar->count() + 1 }} produk</span>
                        </button>
                        <span class="text-xs text-slate-500" x-show="n < 1" x-cloak>Centang minimal 1 produk lain.</span>
                    </div>
                </form>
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
