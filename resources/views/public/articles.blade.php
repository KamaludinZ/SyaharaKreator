<x-layouts.public title="Artikel & Panduan" description="Panduan belanja, perbandingan, dan rekomendasi produk dari SYAHARA KREATOR."
    :canonical="$articles->currentPage() > 1 ? $articles->url($articles->currentPage()) : route('article.index')">
    <div class="mx-auto max-w-6xl px-4 py-10">
        <h1 class="display text-4xl leading-[1.05] text-ink md:text-5xl">Artikel &amp; Panduan</h1>
        @if ($articles->isEmpty())
            <p class="mt-6 text-slate-500">Artikel akan segera hadir.</p>
        @else
            <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($articles as $article)
                    <x-article-card :article="$article" />
                @endforeach
            </div>
            <div class="mt-8">{{ $articles->links() }}</div>
        @endif
    </div>
</x-layouts.public>
