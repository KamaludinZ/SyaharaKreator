@php
    $seo = $article->seo;
    $category = $article->publicCategory();
    $url = route('article.show', $article->slug);
    $tz = config('syahara.timezone');
    $hasAffiliate = $article->products->contains(fn ($p) => $p->activeAffiliateLinks->isNotEmpty());
@endphp
<x-layouts.public
    :title="$seo?->meta_title ?: $article->title"
    :description="$seo?->meta_description ?: ($article->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($article->bodyHtml()), 160))"
    :canonical="$seo?->canonical_url ?: $url"
    :robots="$seo?->noindex ? 'noindex, follow' : 'index, follow'"
    og-type="article"
    :og-image="route('og.article', $article->slug)">
    <x-slot:head>
        <meta property="article:published_time" content="{{ $article->published_at->toAtomString() }}">
        <meta property="article:modified_time" content="{{ $article->updated_at->toAtomString() }}">
        <script type="application/ld+json">{!! json_encode(array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => \Illuminate\Support\Str::limit($article->title, 110, ''),
            'description' => $seo?->meta_description ?: $article->excerpt,
            'image' => array_values(array_filter([$article->cover?->url(), route('og.article', $article->slug)])),
            'datePublished' => $article->published_at->toAtomString(),
            'dateModified' => $article->updated_at->toAtomString(),
            'author' => ['@type' => 'Organization', 'name' => config('app.name'), 'url' => route('about')],
            'publisher' => ['@type' => 'Organization', 'name' => config('app.name'), 'url' => route('home'),
                'logo' => ['@type' => 'ImageObject', 'url' => asset('images/syahara-maskot-320.webp')]],
            'inLanguage' => 'id-ID',
            'articleSection' => $category?->name,
            'mainEntityOfPage' => $url,
        ]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
        <script type="application/ld+json">{!! json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_values(array_filter([
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => route('home')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Artikel', 'item' => route('article.index')],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $article->title, 'item' => $url],
            ])),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    </x-slot:head>

    <article class="mx-auto max-w-3xl px-4 py-10">
        <nav class="text-sm text-slate-500" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-brand-orange">Beranda</a> /
            <a href="{{ route('article.index') }}" class="hover:text-brand-orange">Artikel</a>
            @if ($category) / <a href="{{ route('category.show', $category->slug) }}" class="hover:text-brand-orange">{{ $category->name }}</a>@endif
        </nav>

        <p class="eyebrow mt-4">{{ $article->type->label() }}</p>
        <h1 class="mt-1 display text-4xl leading-[1.05] text-ink md:text-5xl">{{ $article->title }}</h1>
        <p class="mt-3 text-sm text-slate-500">
            Diterbitkan {{ $article->published_at->timezone($tz)->translatedFormat('j F Y') }}
            @if ($article->updated_at->gt($article->published_at->copy()->addDay()))
                · Diperbarui {{ $article->updated_at->timezone($tz)->translatedFormat('j F Y') }}
            @endif
            · {{ $article->readingMinutes() }} menit baca
        </p>

        <x-share-buttons :url="$url" :title="$article->title" class="mt-5" />

        @if ($hasAffiliate)
            <x-affiliate-disclosure class="mt-6" />
        @endif

        @if ($article->cover)
            <img src="{{ $article->cover->url() }}" alt="{{ $article->cover->alt_text ?? '' }}" class="mt-6 w-full rounded-2xl"
                @if ($article->cover->width) width="{{ $article->cover->width }}" height="{{ $article->cover->height }}" @endif>
        @endif

        <div class="prose-syahara mt-8">{!! $article->bodyHtml() !!}</div>

        @if ($article->products->isNotEmpty())
            <section class="mt-12">
                <h2 class="display text-2xl text-ink">Produk yang dibahas</h2>
                <div class="mt-6 space-y-4">
                    @foreach ($article->products as $product)
                        <div class="flex flex-col gap-4 rounded-xl border border-slate-200 p-4 sm:flex-row sm:items-center">
                            <div class="flex-1">
                                <a href="{{ route('product.show', $product->slug) }}" class="font-semibold text-ink hover:text-brand-orange">{{ $product->name }}</a>
                                @if ($product->latestPrice)
                                    <p class="text-sm"><strong>{{ $product->latestPrice->formatted() }}</strong>
                                        <span class="text-xs text-slate-500">· dicek {{ $product->latestPrice->checked_at->timezone($tz)->translatedFormat('j M Y') }} · {{ $product->latestPrice->source }}</span></p>
                                @endif
                            </div>
                            @foreach ($product->activeAffiliateLinks->take(1) as $link)
                                <a href="{{ route('affiliate.go', $link) }}" rel="sponsored nofollow noopener" target="_blank" class="btn-orange">
                                    {{ $link->label ?: 'Lihat di '.$link->program->name }}
                                </a>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($article->tags->isNotEmpty())
            <p class="mt-10 flex flex-wrap gap-2 text-sm">
                @foreach ($article->tags as $tag)<span class="badge bg-paper text-slate-600">#{{ $tag->name }}</span>@endforeach
            </p>
        @endif

        <div class="mt-10 rounded-2xl border-2 border-ink bg-paper p-5 shadow-[4px_4px_0_var(--color-ink)]">
            <p class="display text-xl text-ink">Bermanfaat? Bagikan ke teman yang sedang mencari.</p>
            <x-share-buttons :url="$url" :title="$article->title" heading="Kirim lewat" class="mt-3" />
        </div>
    </article>

    @if ($related->isNotEmpty())
        <section class="mx-auto max-w-6xl px-4">
            <h2 class="display text-2xl text-ink">Baca juga</h2>
            <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($related as $item)<x-article-card :article="$item" />@endforeach
            </div>
        </section>
    @endif
</x-layouts.public>
