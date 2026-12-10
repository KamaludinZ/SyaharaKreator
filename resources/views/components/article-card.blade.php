@props(['article'])
<article class="flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm transition hover:shadow-md">
    <a href="{{ route('article.show', $article->slug) }}" class="block aspect-[16/9] bg-surface">
        @if ($article->cover)
            <img src="{{ $article->cover->url() }}" alt="{{ $article->cover->alt_text ?? '' }}" loading="lazy"
                @if ($article->cover->width) width="{{ $article->cover->width }}" height="{{ $article->cover->height }}" @endif
                class="h-full w-full object-cover">
        @endif
    </a>
    <div class="flex flex-1 flex-col p-4">
        <p class="text-xs font-semibold uppercase tracking-wide text-brand-green">{{ $article->type->label() }}</p>
        <h3 class="mt-1 font-semibold text-slate-900">
            <a href="{{ route('article.show', $article->slug) }}" class="hover:text-navy">{{ $article->title }}</a>
        </h3>
        @if ($article->excerpt)
            <p class="mt-1 line-clamp-3 text-sm text-slate-600">{{ $article->excerpt }}</p>
        @endif
        <p class="mt-auto pt-3 text-xs text-slate-500">{{ $article->published_at->timezone(config('syahara.timezone'))->translatedFormat('j M Y') }}</p>
    </div>
</article>
