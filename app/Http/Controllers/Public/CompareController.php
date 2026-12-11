<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Modules\Affiliate\AffiliateUrlGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/** Perbandingan 2–4 produk terbit. Hanya menampilkan data yang tercatat di katalog. */
class CompareController extends Controller
{
    public const MAX = 4;

    public function __invoke(Request $request, AffiliateUrlGuard $guard): View
    {
        $slugs = collect((array) $request->query('p', []))
            ->filter(fn ($s) => is_string($s) && $s !== '')
            ->map(fn ($s) => mb_substr($s, 0, 220))
            ->unique()->take(self::MAX)->values();

        $products = Product::published()->whereIn('slug', $slugs)
            ->with(['category', 'brand', 'attributes', 'latestPrice', 'activeAffiliateLinks.program'])
            ->get()
            ->sortBy(fn ($p) => $slugs->search($p->slug))
            ->values();

        // Gabungan nama spesifikasi dari semua produk, urut sesuai kemunculan.
        $attributeNames = $products->flatMap(fn ($p) => $p->attributes->pluck('attribute_name'))->unique()->values();

        $links = $products->mapWithKeys(fn ($p) => [$p->id => $p->activeAffiliateLinks
            ->first(fn ($l) => $guard->isAllowed($l->affiliate_url, $l->program))]);

        $category = $products->map(fn ($p) => $p->publicCategory())->filter()->first();

        return view('public.compare', [
            'products' => $products,
            'attributeNames' => $attributeNames,
            'links' => $links,
            'category' => $category,
            'suggestions' => $products->count() < self::MAX ? $this->suggestions($products, $category) : collect(),
            'categories' => $products->count() < 2
                ? Category::active()->whereNull('parent_id')->ordered()->limit(8)->get()
                : collect(),
        ]);
    }

    /** Produk lain dari kategori yang sama, untuk ditambahkan ke perbandingan. */
    private function suggestions(Collection $products, ?Category $category): Collection
    {
        if (! $category) {
            return collect();
        }

        return Product::published()
            ->where('category_id', $category->id)
            ->whereNotIn('id', $products->pluck('id'))
            ->with(['latestPrice'])
            ->latest('updated_at')
            ->limit(4)
            ->get();
    }

    /** URL perbandingan untuk daftar slug tertentu. */
    public static function url(iterable $slugs): string
    {
        $slugs = collect($slugs)->values()->take(self::MAX);

        return $slugs->isEmpty() ? route('compare') : route('compare', ['p' => $slugs->all()]);
    }
}
