@props(['product'])
<article class="card-sticker flex h-full flex-col overflow-hidden">
    <a href="{{ route('product.show', $product->slug) }}" class="block aspect-[4/3] border-b-2 border-ink/90 bg-white">
        @if ($product->image_url)
            <img src="{{ $product->image_url }}" alt="{{ $product->name }}" loading="lazy" width="400" height="300" class="h-full w-full object-cover">
        @else
            <div class="bg-kawung-light grid h-full place-items-center">
                <x-logo-mark class="h-10 w-10 opacity-30 grayscale" />
                <span class="sr-only">Belum ada gambar</span>
            </div>
        @endif
    </a>
    <div class="flex flex-1 flex-col p-3 sm:p-4">
        @if ($product->publicCategory())
            <p class="text-[11px] font-bold tracking-wide text-brand-orange uppercase">{{ $product->publicCategory()->name }}</p>
        @endif
        <h3 class="mt-1 text-sm leading-snug font-bold text-ink sm:text-base">
            <a href="{{ route('product.show', $product->slug) }}" class="hover:text-brand-orange">{{ $product->name }}</a>
        </h3>
        @if ($product->summary)
            <p class="mt-1 line-clamp-2 text-sm text-slate-600">{{ $product->summary }}</p>
        @endif
        @if ($product->latestPrice)
            <div class="mt-auto pt-3">
                <p class="display text-lg text-ink sm:text-xl">{{ $product->latestPrice->formatted() }}</p>
                <p class="stamp mt-1">✓ dicek {{ $product->latestPrice->checked_at->timezone(config('syahara.timezone'))->translatedFormat('j M Y') }} · {{ $product->latestPrice->source }}</p>
            </div>
        @endif
    </div>
</article>
