<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Modules\Affiliate\AffiliateUrlGuard;
use Illuminate\View\View;

class ArticleController extends Controller
{
    public function index(): View
    {
        return view('public.articles', [
            'articles' => Article::live()->with(['category', 'cover'])->latest('published_at')->paginate(12),
        ]);
    }

    public function show(string $slug, AffiliateUrlGuard $guard): View
    {
        $article = Article::live()->where('slug', $slug)
            ->with(['category', 'author', 'cover', 'tags', 'seo',
                'products' => fn ($q) => $q->published()->with(['latestPrice', 'activeAffiliateLinks.program', 'category'])])
            ->firstOrFail();

        // Hanya tombol beli yang memang akan diteruskan oleh /go.
        $article->products->each(fn ($product) => $product->setRelation(
            'activeAffiliateLinks',
            $product->activeAffiliateLinks->filter(fn ($l) => $guard->isAllowed($l->affiliate_url, $l->program))->values()
        ));

        $related = Article::live()->with('cover')->whereKeyNot($article->id)
            ->when($article->category_id, fn ($q) => $q->where('category_id', $article->category_id))
            ->latest('published_at')->limit(3)->get();

        return view('public.article', compact('article', 'related'));
    }
}
