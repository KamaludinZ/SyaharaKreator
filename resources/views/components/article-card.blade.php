@props(['article'])
<article class="card-sticker flex h-full flex-col overflow-hidden">
    <a href="{{ route('article.show', $article->slug) }}" class="relative block aspect-[16/9] border-b-2 border-ink/90 bg-white">
        @if ($article->cover)
            <img src="{{ $article->cover->url() }}" alt="{{ $article->cover->alt_text ?? '' }}" loading="lazy"
                @if ($article->cover->width) width="{{ $article->cover->width }}" height="{{ $article->cover->height }}" @endif
                class="h-full w-full object-cover">
        @else
            <div class="bg-kawung-light grid h-full place-items-center" aria-hidden="true">
                <x-logo-mark class="h-12 w-12 opacity-25 grayscale" />
            </div>
        @endif
        <span class="absolute top-3 left-3 rounded-full border-2 border-ink bg-sun px-2.5 py-0.5 text-[11px] font-bold text-ink">{{ $article->type->label() }}</span>
    </a>
    <div class="flex flex-1 flex-col p-4">
        <h3 class="font-bold leading-snug text-ink">
            <a href="{{ route('article.show', $article->slug) }}" class="hover:text-brand-orange">{{ $article->title }}</a>
        </h3>
        @if ($article->excerpt)
            <p class="mt-1 line-clamp-3 text-sm text-slate-600">{{ $article->excerpt }}</p>
        @endif
        <p class="mt-auto pt-3 text-xs font-semibold text-slate-500">{{ $article->published_at->timezone(config('syahara.timezone'))->translatedFormat('j M Y') }}</p>
    </div>
</article>
