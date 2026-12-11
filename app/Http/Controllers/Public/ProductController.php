<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Modules\Affiliate\AffiliateUrlGuard;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function show(string $slug, AffiliateUrlGuard $guard): View
    {
        $product = Product::published()->where('slug', $slug)
            ->with(['category', 'brand', 'attributes', 'latestPrice', 'activeAffiliateLinks.program'])
            ->firstOrFail();

        // Saringan kedua: hanya tampilkan link yang memang akan diteruskan oleh /go.
        $links = $product->activeAffiliateLinks
            ->filter(fn ($link) => $guard->isAllowed($link->affiliate_url, $link->program))
            ->values();

        // Produk serupa (kategori sama) untuk dibandingkan langsung.
        $similar = $product->publicCategory()
            ? Product::published()
                ->where('category_id', $product->category_id)
                ->whereKeyNot($product->getKey())
                ->with(['latestPrice', 'brand'])
                ->latest('updated_at')
                ->limit(CompareController::MAX - 1)
                ->get()
            : collect();

        return view('public.product', ['product' => $product, 'links' => $links, 'similar' => $similar]);
    }
}
