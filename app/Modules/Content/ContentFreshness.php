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

        return Article::where('status', ArticleStatus::Published)
            ->with('products.latestPrice')
            ->oldest('updated_at')
            ->limit(500)
            ->get()
            ->map(function (Article $article) use ($articleBefore, $priceBefore) {
                $reasons = [];
                if ($article->updated_at->lt($articleBefore)) {
                    $reasons[] = 'tidak diubah > '.self::ARTICLE_DAYS.' hari';
                }
                $stale = $article->products->filter(fn ($p) => ! $p->latestPrice || $p->latestPrice->checked_at->lt($priceBefore));
                if ($stale->isNotEmpty()) {
                    $reasons[] = 'harga belum dicek > '.self::PRICE_DAYS.' hari: '.$stale->pluck('name')->implode(', ');
                }

                return ['article' => $article, 'reasons' => $reasons];
            })
            ->filter(fn ($row) => $row['reasons'] !== [])
            ->take($limit)
            ->values();
    }
}
