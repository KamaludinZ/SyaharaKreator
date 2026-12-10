<?php

namespace App\Livewire\Studio;

use App\Enums\ArticleStatus;
use App\Enums\PublishStatus;
use App\Models\AffiliateClick;
use App\Models\AffiliateLink;
use App\Models\Article;
use App\Models\Category;
use App\Models\Product;
use App\Modules\AI\AiBudget;
use App\Modules\Content\ContentFreshness;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.studio')]
#[Title('Overview')]
class Dashboard extends Component
{
    public function render(AiBudget $budget, ContentFreshness $freshness)
    {
        return view('livewire.studio.dashboard', [
            'stats' => [
                'Produk terbit' => Product::where('status', PublishStatus::Published)->count(),
                'Produk draf' => Product::where('status', PublishStatus::Draft)->count(),
                'Kategori' => Category::count(),
                'Link affiliate' => AffiliateLink::count(),
                'Klik 30 hari' => AffiliateClick::where('clicked_at', '>=', now()->subDays(30))->count(),
                'Artikel terbit' => Article::where('status', ArticleStatus::Published)->count(),
                'Artikel menunggu review' => Article::where('status', ArticleStatus::Review)->count(),
                'Draf artikel' => Article::where('status', ArticleStatus::Draft)->count(),
            ],
            'aiSpent' => $budget->spentThisMonthIdr(),
            'aiLimit' => $budget->limitIdr(),
            'staleArticles' => $freshness->staleArticles(),
            'recentProducts' => Product::latest('updated_at')->limit(5)->get(),
        ]);
    }
}
