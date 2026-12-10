<?php

namespace App\Livewire\Studio;

use App\Livewire\Concerns\RequiresCatalogAccess;
use App\Models\Category;
use App\Modules\Catalog\OpportunityScorer;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.studio')]
#[Title('Peluang Produk')]
class Opportunities extends Component
{
    use RequiresCatalogAccess, WithPagination;

    #[Url(as: 'kategori')]
    public ?string $categoryId = null;

    public function updatedCategoryId(): void
    {
        $this->resetPage();
    }

    public function render(OpportunityScorer $scorer)
    {
        $all = $scorer->score($this->categoryId ?: null);
        $perPage = 25;
        $page = max(1, $this->getPage());
        $rows = new LengthAwarePaginator($all->forPage($page, $perPage)->values(), $all->count(), $perPage, $page);

        return view('livewire.studio.opportunities', [
            'rows' => $rows,
            'categories' => Category::ordered()->get(['id', 'name']),
        ]);
    }
}
