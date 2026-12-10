<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Category;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function show(string $slug): View
    {
        $category = Category::active()->where('slug', $slug)->firstOrFail();

        return view('public.category', [
            'category' => $category,
            'products' => $category->publishedProducts()->with(['brand', 'latestPrice'])
                ->orderBy('name')->paginate(12),
            'articles' => Article::live()->where('category_id', $category->id)->with('cover')
                ->latest('published_at')->limit(6)->get(),
        ]);
    }
}
