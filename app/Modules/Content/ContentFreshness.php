<?php

namespace App\Modules\Content;

use App\Enums\ArticleStatus;
use App\Models\Article;
use Illuminate\Support\Collection;

/** Pengingat pembaruan konten: artikel terbit yang lama tidak diubah atau harga produknya sudah lama tidak dicek. */
class ContentFreshness
{
    public const ARTICLE_DAYS = 180;

    public const PRICE_DAYS = 30;

    /** @return Collection<int, array{article: Article, reasons: list<string>}> */
    public function staleArticles(int $limit = 10): Collection
    {
        $articleBefore = now()->subDays(self::ARTICLE_DAYS);
        $priceBefore = now()->subDays(self::PRICE_DAYS);

        // Produk yang tidak punya harga yang dicek dalam 30 hari terakhir (dihitung di database).
        $stalePrice = fn ($q) => $q->whereDoesntHave('prices', fn ($p) => $p->where('checked_at', '>=', $priceBefore));

        $articles = Article::where('status', ArticleStatus::Published)
            ->where(fn ($q) => $q->where('updated_at', '<', $articleBefore)->orWhereHas('products', $stalePrice))
            ->with(['products' => $stalePrice])
            ->oldest('updated_at')
            ->limit($limit)
            ->get(['id', 'title', 'slug', 'updated_at']);

        return $articles->map(function (Article $article) use ($articleBefore) {
            $reasons = [];
            if ($article->updated_at->lt($articleBefore)) {
                $reasons[] = 'tidak diubah > '.self::ARTICLE_DAYS.' hari';
            }
            if ($article->products->isNotEmpty()) {
                $reasons[] = 'harga belum dicek > '.self::PRICE_DAYS.' hari: '.$article->products->pluck('name')->implode(', ');
            }

            return ['article' => $article, 'reasons' => $reasons];
        })->values();
    }
}
