<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function show(string $slug): View
    {
        $product = Product::published()->where('slug', $slug)
            ->with(['category', 'brand', 'attributes', 'latestPrice', 'activeAffiliateLinks.program'])
            ->firstOrFail();

        return view('public.product', ['product' => $product]);
    }
}
