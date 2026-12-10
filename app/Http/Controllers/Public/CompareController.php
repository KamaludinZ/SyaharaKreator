<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Modules\Affiliate\AffiliateUrlGuard;
use Illuminate\Http\Request;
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
            ->with(['brand', 'attributes', 'latestPrice', 'activeAffiliateLinks.program'])
            ->get()
            ->sortBy(fn ($p) => $slugs->search($p->slug))
            ->values();

        // Gabungan nama spesifikasi dari semua produk, urut sesuai kemunculan.
        $attributeNames = $products->flatMap(fn ($p) => $p->attributes->pluck('attribute_name'))->unique()->values();

        $links = $products->mapWithKeys(fn ($p) => [$p->id => $p->activeAffiliateLinks
            ->first(fn ($l) => $guard->isAllowed($l->affiliate_url, $l->program))]);

        return view('public.compare', compact('products', 'attributeNames', 'links'));
    }
}
