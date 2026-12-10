<?php

namespace App\Livewire\Studio\Articles;

use App\Enums\ArticleStatus;
use App\Enums\ArticleType;
use App\Livewire\Concerns\HasNotice;
use App\Livewire\Concerns\RequiresContentAccess;
use App\Models\ActivityLog;
use App\Models\Article;
use App\Models\Category;
use App\Models\Media;
use App\Models\Product;
use App\Models\Redirect;
use App\Models\Tag;
use App\Models\User;
use App\Modules\Content\ArticleWorkflow;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.studio')]
class Form extends Component
{
    use HasNotice, RequiresContentAccess;

    public ?Article $article = null;

    public string $title = '';

    public string $slug = '';

    public string $type = 'guide';

    public ?string $category_id = null;

    public ?string $cover_media_id = null;

    // Kalender konten
    public string $planned_at = '';

    public ?string $assigned_to = null;

    public string $excerpt = '';

    public string $body = '';

    public string $tags = '';

    // SEO
    public string $meta_title = '';

    public string $meta_description = '';

    public string $focus_keyword = '';

    public string $canonical_url = '';

    public bool $noindex = false;

    // Produk terkait
    public ?string $attach_product_id = null;

    // Jadwal terbit (WIB), kosong = sekarang
    public string $publish_at = '';

    public bool $preview = false;

    /** Versi artikel saat form dibuka; dipakai untuk mendeteksi perubahan oleh orang lain. */
    public int $loadedVersion = 0;

    public function mount(?Article $article = null): void
    {
        if ($article?->exists) {
            $this->article = $article;
            $this->loadedVersion = (int) $article->version;
            $this->fill($article->only(['title', 'slug', 'category_id', 'cover_media_id', 'assigned_to']));
            $this->planned_at = (string) $article->planned_at?->toDateString();
            $this->type = $article->type->value;
            $this->excerpt = (string) $article->excerpt;
            $this->body = (string) $article->body;
            $this->tags = $article->tags->pluck('name')->implode(', ');

            if ($seo = $article->seo) {
                $this->meta_title = (string) $seo->meta_title;
                $this->meta_description = (string) $seo->meta_description;
                $this->focus_keyword = (string) $seo->focus_keyword;
                $this->canonical_url = (string) $seo->canonical_url;
                $this->noindex = $seo->noindex;
            }
        }
    }

    public function updatedTitle(string $value): void
    {
        if (! $this->article) {
            $this->slug = Str::slug($value);
        }
    }

    /** Editor tidak boleh mengubah artikel yang sudah terbit tanpa admin. */
    protected function canEdit(): bool
    {
        return ! $this->article
            || ! in_array($this->article->status, [ArticleStatus::Published, ArticleStatus::Archived], true)
            || Gate::allows('publish-articles');
    }

    public function save(ArticleWorkflow $workflow)
    {
        abort_unless($this->canEdit(), 403);

        if ($this->article && (int) $this->article->fresh()->version !== $this->loadedVersion) {
            throw ValidationException::withMessages([
                'status' => 'Artikel ini sudah diubah orang lain sejak Anda membukanya. Muat ulang halaman agar perubahan mereka tidak tertimpa.',
            ]);
        }

        $this->slug = Str::lower(trim($this->slug));

        $data = $this->validate([
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['required', 'alpha_dash:ascii', 'max:220', Rule::unique('articles', 'slug')->ignore($this->article?->id)],
            'type' => ['required', Rule::enum(ArticleType::class)],
            'category_id' => ['nullable', 'exists:categories,id'],
            'cover_media_id' => ['nullable', 'exists:media,id'],
            'planned_at' => ['nullable', 'date'],
            'assigned_to' => ['nullable', Rule::exists('users', 'id')->where('status', 'active')],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['nullable', 'string', 'max:200000'],
            'tags' => ['nullable', 'string', 'max:500'],
            'meta_title' => ['nullable', 'string', 'max:70'],
            'meta_description' => ['nullable', 'string', 'max:170'],
            'focus_keyword' => ['nullable', 'string', 'max:100'],
            'canonical_url' => ['nullable', 'url:https', 'max:2048'],
            'noindex' => ['boolean'],
        ], attributes: [
            'title' => 'judul', 'type' => 'jenis', 'category_id' => 'kategori', 'cover_media_id' => 'gambar sampul',
            'excerpt' => 'ringkasan', 'body' => 'isi', 'tags' => 'tag', 'meta_title' => 'meta title',
            'meta_description' => 'meta description', 'focus_keyword' => 'focus keyword', 'canonical_url' => 'canonical URL',
        ]);

        $isNew = ! $this->article;
        $oldSlug = $this->article?->slug;
        $wasLive = $this->article?->isLive() ?? false;

        DB::transaction(function () use ($data, $workflow) {
            $fields = collect($data)->only(['title', 'type', 'excerpt', 'body'])->all();
            $fields['slug'] = Str::lower($data['slug']);
            $fields['category_id'] = $data['category_id'] ?: null;
            $fields['cover_media_id'] = $data['cover_media_id'] ?: null;
            $fields['planned_at'] = $data['planned_at'] ?: null;
            $fields['assigned_to'] = $data['assigned_to'] ?: null;

            if (! $this->article) {
                $fields['author_id'] = auth()->id();
                $fields['status'] = ArticleStatus::Draft;
            }

            $this->article = Article::updateOrCreate(['id' => $this->article?->id], $fields);

            $this->article->seo()->updateOrCreate([], [
                'meta_title' => $data['meta_title'] ?: null,
                'meta_description' => $data['meta_description'] ?: null,
                'focus_keyword' => $data['focus_keyword'] ?: null,
                'canonical_url' => $data['canonical_url'] ?: null,
                'noindex' => $data['noindex'],
            ]);

            $tagIds = collect(explode(',', (string) $data['tags']))
                ->map(fn ($t) => trim($t))
                ->filter(fn ($t) => $t !== '' && Str::slug($t) !== '')
                ->unique(fn ($t) => Str::slug($t))
                ->map(fn ($t) => Tag::firstOrCreate(['slug' => Str::slug($t)], ['name' => $t])->id);
            $this->article->tags()->sync($tagIds);

            $workflow->snapshot($this->article, auth()->user());
        });

        // URL lama tetap berfungsi (301) bila slug artikel yang sudah tayang diubah.
        if ($wasLive && $oldSlug !== $this->article->slug) {
            Redirect::record(route('article.show', $oldSlug), route('article.show', $this->article->slug));
        }

        $this->loadedVersion = (int) $this->article->version;
        ActivityLog::record($isNew ? 'article.created' : 'article.updated', $this->article);

        if ($isNew) {
            session()->flash('status', 'Draf artikel dibuat.');

            return $this->redirectRoute('studio.articles.edit', $this->article, navigate: true);
        }

        $this->notify('Artikel disimpan (versi '.$this->article->version.').');
    }

    public function submitForReview(ArticleWorkflow $workflow): void
    {
        abort_unless($this->article, 404);
        $this->save($workflow);
        $workflow->submitForReview($this->article);
        $this->notify('Artikel diajukan untuk review. Admin/owner akan memeriksa sebelum terbit.');
    }

    public function publish(ArticleWorkflow $workflow): void
    {
        abort_unless($this->article, 404);
        Gate::authorize('publish-articles');
        $this->validate(['publish_at' => ['nullable', 'date_format:Y-m-d\TH:i']], attributes: ['publish_at' => 'jadwal terbit']);

        $this->save($workflow);

        $at = $this->publish_at
            ? Carbon::createFromFormat('Y-m-d\TH:i', $this->publish_at, config('syahara.timezone'))->utc()
            : null;

        $workflow->publish($this->article, auth()->user(), $at);
        $this->article->refresh();
        $this->notify($this->article->isScheduled()
            ? 'Artikel dijadwalkan terbit '.$this->article->published_at->timezone(config('syahara.timezone'))->translatedFormat('j F Y H:i').' WIB.'
            : 'Artikel diterbitkan.');
    }

    public function unpublish(ArticleWorkflow $workflow): void
    {
        abort_unless($this->article, 404);
        $workflow->unpublish($this->article);
        $this->notify('Artikel ditarik dari website dan kembali menjadi draf.');
    }

    public function archive(ArticleWorkflow $workflow): void
    {
        abort_unless($this->article, 404);
        $workflow->archive($this->article);
        $this->notify('Artikel diarsipkan.');
    }

    public function restoreToDraft(ArticleWorkflow $workflow): void
    {
        abort_unless($this->article, 404);
        $workflow->restoreToDraft($this->article);
        $this->notify('Artikel dikembalikan menjadi draf.');
    }

    public function restoreVersion(string $versionId): void
    {
        abort_unless($this->article && $this->canEdit(), 403);
        $version = $this->article->versions()->findOrFail($versionId);
        $this->title = $version->title;
        $this->body = (string) $version->body;
        $this->notify('Isi versi '.$version->version.' dimuat ke editor. Klik Simpan untuk memakainya.');
    }

    public function attachProduct(): void
    {
        abort_unless($this->article && $this->canEdit(), 403);
        $this->validate(['attach_product_id' => ['required', 'exists:products,id']], attributes: ['attach_product_id' => 'produk']);

        $position = (int) $this->article->products()->max('article_products.position') + 1;
        $this->article->products()->syncWithoutDetaching([$this->attach_product_id => ['position' => $position]]);
        $this->attach_product_id = null;
    }

    public function detachProduct(string $productId): void
    {
        abort_unless($this->article && $this->canEdit(), 403);
        $this->article->products()->detach($productId);
    }

    public function render()
    {
        $this->article?->load(['products', 'versions.author', 'author', 'approver']);

        return view('livewire.studio.articles.form', [
            'categories' => Category::ordered()->get(),
            'team' => User::where('status', 'active')->orderBy('name')->get(['id', 'name']),
            'types' => ArticleType::cases(),
            'images' => Media::where('mime_type', 'like', 'image/%')->latest()->limit(100)->get(),
            'products' => Product::orderBy('name')->get(['id', 'name']),
            'canEdit' => $this->canEdit(),
            'canPublish' => Gate::allows('publish-articles'),
            'checks' => $this->seoChecks(),
        ])->title($this->article ? 'Edit artikel' : 'Artikel baru');
    }

    /** Checklist on-page SEO sederhana (dokumen bagian 7.2). */
    protected function seoChecks(): array
    {
        $keyword = Str::lower(trim($this->focus_keyword));
        $body = Str::lower($this->body);
        $words = str_word_count(strip_tags($this->body));
        $h1 = preg_match_all('/^#\s/m', $this->body);

        return [
            ['Focus keyword diisi', $keyword !== ''],
            ['Keyword muncul di judul', $keyword !== '' && str_contains(Str::lower($this->title), $keyword)],
            ['Keyword muncul di isi', $keyword !== '' && str_contains($body, $keyword)],
            ['Meta description 50–170 karakter', mb_strlen($this->meta_description) >= 50],
            ['Isi minimal 300 kata ('.$words.' kata)', $words >= 300],
            ['Tidak ada H1 tambahan di isi (judul sudah H1)', $h1 === 0],
            ['Ada subjudul (## ...)', (bool) preg_match('/^##\s/m', $this->body)],
            ['Ada link internal ke halaman lain di situs', str_contains($this->body, '](/') || str_contains($this->body, '('.rtrim(config('app.url'), '/'))],
            ['Gambar sampul dipilih', filled($this->cover_media_id)],
        ];
    }
}
