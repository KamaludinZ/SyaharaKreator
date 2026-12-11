{!! '<'.'?xml version="1.0" encoding="UTF-8"?>' !!}
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
    <channel>
        <title>{{ config('app.name') }} — Artikel terbaru</title>
        <link>{{ route('home') }}</link>
        <description>Panduan belanja, rekomendasi, dan informasi produk yang jujur untuk pembaca Indonesia.</description>
        <language>id</language>
        <atom:link href="{{ route('feed') }}" rel="self" type="application/rss+xml"/>
        @if ($articles->isNotEmpty())<lastBuildDate>{{ $articles->first()->published_at->toRssString() }}</lastBuildDate>@endif
        @foreach ($articles as $a)
            <item>
                <title>{{ $a->title }}</title>
                <link>{{ route('article.show', $a->slug) }}</link>
                <guid isPermaLink="true">{{ route('article.show', $a->slug) }}</guid>
                <pubDate>{{ $a->published_at->toRssString() }}</pubDate>
                <category>{{ $a->type->label() }}</category>
                @if ($a->excerpt)<description>{{ $a->excerpt }}</description>@endif
            </item>
        @endforeach
    </channel>
</rss>
