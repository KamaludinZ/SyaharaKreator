<?php

namespace App\Livewire\Studio\Products;

use App\Enums\PublishStatus;
use App\Models\Category;
use App\Models\Product;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.studio')]
#[Title('Produk')]
class Index extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $status = '';

    #[Url]
    public string $category = '';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $products = Product::query()
            ->with(['category', 'brand', 'latestPrice'])
            ->withCount('affiliateLinks')
            ->when($this->search !== '', fn ($q) => $q->where('name', 'like', '%'.$this->search.'%'))
            ->when(PublishStatus::tryFrom($this->status), fn ($q, $s) => $q->where('status', $s))
            ->when($this->category !== '', fn ($q) => $q->where('category_id', $this->category))
            ->latest('updated_at')
            ->paginate(15);

        return view('livewire.studio.products.index', [
            'products' => $products,
            'categories' => Category::ordered()->get(),
            'statuses' => PublishStatus::cases(),
        ]);
    }
}
