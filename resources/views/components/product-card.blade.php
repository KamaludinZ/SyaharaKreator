@props(['product'])
<article class="flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm transition hover:shadow-md">
    <a href="{{ route('product.show', $product->slug) }}" class="block aspect-[4/3] bg-surface">
        @if ($product->image_url)
            <img src="{{ $product->image_url }}" alt="{{ $product->name }}" loading="lazy" width="400" height="300" class="h-full w-full object-cover">
        @else
            <div class="grid h-full place-items-center text-sm text-slate-400">Belum ada gambar</div>
        @endif
    </a>
    <div class="flex flex-1 flex-col p-3 sm:p-4">
        @if ($product->publicCategory())
            <p class="text-xs font-semibold uppercase tracking-wide text-brand-green">{{ $product->publicCategory()->name }}</p>
        @endif
        <h3 class="mt-1 text-sm font-semibold text-slate-900 sm:text-base">
            <a href="{{ route('product.show', $product->slug) }}" class="hover:text-navy">{{ $product->name }}</a>
        </h3>
        @if ($product->summary)
            <p class="mt-1 line-clamp-2 text-sm text-slate-600">{{ $product->summary }}</p>
        @endif
        @if ($product->latestPrice)
            <p class="mt-auto pt-3 text-sm">
                <span class="font-bold text-navy">{{ $product->latestPrice->formatted() }}</span>
                <span class="block text-xs text-slate-500">dicek {{ $product->latestPrice->checked_at->timezone(config('syahara.timezone'))->translatedFormat('j M Y') }} · {{ $product->latestPrice->source }}</span>
            </p>
        @endif
    </div>
</article>
