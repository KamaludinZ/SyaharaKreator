<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Category;
use App\Models\Product;
use App\Models\SiteSetting;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;

class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $urls = collect([
            ['loc' => route('home'), 'lastmod' => null],
        ])->merge(
            Category::active()->get(['slug', 'updated_at'])->map(fn ($c) => ['loc' => route('category.show', $c->slug), 'lastmod' => $c->updated_at])
        )->merge(
            Product::published()->toBase()->get(['slug', 'updated_at'])->map(fn ($p) => ['loc' => route('product.show', $p->slug), 'lastmod' => $p->updated_at ? Carbon::parse($p->updated_at) : null])
        )->merge(
            Article::live()->whereDoesntHave('seo', fn ($q) => $q->where('noindex', true))
                ->where(fn ($q) => $q->whereDoesntHave('seo')->orWhereHas('seo', fn ($s) => $s->whereNull('canonical_url')))
                ->toBase()->get(['articles.slug', 'articles.updated_at'])->map(fn ($a) => ['loc' => route('article.show', $a->slug), 'lastmod' => $a->updated_at ? Carbon::parse($a->updated_at) : null])
        )->merge(
            collect(['article.index', 'about', 'contact', 'privacy', 'disclaimer', 'terms'])->map(fn ($r) => ['loc' => route($r), 'lastmod' => null])
        );

        return response()->view('public.sitemap', ['urls' => $urls])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    /** RSS: 30 artikel terbaru, untuk pembaca RSS & layanan berbagi otomatis. */
    public function feed(): Response
    {
        $articles = Article::live()->whereDoesntHave('seo', fn ($q) => $q->where('noindex', true))
            ->latest('published_at')->limit(30)->get(['id', 'title', 'slug', 'excerpt', 'type', 'published_at', 'updated_at']);

        return response()->view('public.feed', ['articles' => $articles])
            ->header('Content-Type', 'application/rss+xml; charset=UTF-8');
    }

    public function robots(): Response
    {
        $lines = app()->isProduction()
            ? ['User-agent: *', 'Disallow: /studio', 'Disallow: /login', 'Disallow: /go/', '', 'Sitemap: '.route('sitemap')]
            : ['User-agent: *', 'Disallow: /'];

        return response(implode("\n", $lines)."\n")->header('Content-Type', 'text/plain');
    }

    /** ads.txt untuk AdSense, dibuat dari ID penerbit di Pengaturan. */
    public function adsTxt(): Response
    {
        $client = (string) SiteSetting::get('adsense_client');

        abort_unless(preg_match('/^ca-pub-(\d{10,20})$/', $client, $m), 404);

        return response("google.com, pub-{$m[1]}, DIRECT, f08c47fec0942fa0\n")->header('Content-Type', 'text/plain');
    }
}
