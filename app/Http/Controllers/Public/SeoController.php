<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $urls = collect([
            ['loc' => route('home'), 'lastmod' => null],
        ])->merge(
            Category::active()->get()->map(fn ($c) => ['loc' => route('category.show', $c->slug), 'lastmod' => $c->updated_at])
        )->merge(
            Product::published()->get()->map(fn ($p) => ['loc' => route('product.show', $p->slug), 'lastmod' => $p->updated_at])
        )->merge(
            collect(['about', 'contact', 'privacy', 'disclaimer', 'terms'])->map(fn ($r) => ['loc' => route($r), 'lastmod' => null])
        );

        return response()->view('public.sitemap', ['urls' => $urls])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots(): Response
    {
        $lines = app()->isProduction()
            ? ['User-agent: *', 'Disallow: /studio', 'Disallow: /login', 'Disallow: /go/', '', 'Sitemap: '.route('sitemap')]
            : ['User-agent: *', 'Disallow: /'];

        return response(implode("\n", $lines)."\n")->header('Content-Type', 'text/plain');
    }
}
