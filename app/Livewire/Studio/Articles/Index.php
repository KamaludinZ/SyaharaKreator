<?php

namespace App\Livewire\Studio\Articles;

use App\Enums\ArticleStatus;
use App\Livewire\Concerns\RequiresContentAccess;
use App\Models\Article;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.studio')]
#[Title('Artikel')]
class Index extends Component
{
    use RequiresContentAccess, WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $status = '';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $search = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($this->search));

        return view('livewire.studio.articles.index', [
            'articles' => Article::query()
                ->with(['category', 'author'])
                ->when($search !== '', fn ($q) => $q->whereLike('title', "%{$search}%", caseSensitive: false))
                ->when(ArticleStatus::tryFrom($this->status), fn ($q, $s) => $q->where('status', $s))
                ->latest('updated_at')
                ->paginate(15),
            'statuses' => ArticleStatus::cases(),
            'reviewCount' => Article::where('status', ArticleStatus::Review)->count(),
        ]);
    }
}
