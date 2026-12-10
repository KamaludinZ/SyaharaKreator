<?php

namespace App\Livewire\Studio;

use App\Enums\PublishStatus;
use App\Models\AffiliateClick;
use App\Models\AffiliateLink;
use App\Models\Category;
use App\Models\Product;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.studio')]
#[Title('Overview')]
class Dashboard extends Component
{
    public function render()
    {
        return view('livewire.studio.dashboard', [
            'stats' => [
                'Produk terbit' => Product::where('status', PublishStatus::Published)->count(),
                'Produk draf' => Product::where('status', PublishStatus::Draft)->count(),
                'Kategori' => Category::count(),
                'Link affiliate' => AffiliateLink::count(),
                'Klik 30 hari' => AffiliateClick::where('clicked_at', '>=', now()->subDays(30))->count(),
            ],
            'recentProducts' => Product::latest('updated_at')->limit(5)->get(),
        ]);
    }
}
