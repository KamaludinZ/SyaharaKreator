<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Category;
use App\Models\Product;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        return view('public.home', [
            'categories' => Category::active()->whereNull('parent_id')->ordered()
                ->withCount('publishedProducts')->get(),
            'products' => Product::published()->with(['category', 'brand', 'latestPrice'])
                ->latest('updated_at')->limit(8)->get(),
            'articles' => Article::live()->with(['cover'])->latest('published_at')->limit(6)->get(),
        ]);
    }
}
