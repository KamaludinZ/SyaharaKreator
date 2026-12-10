<?php

namespace App\Models;

use App\Enums\ActiveStatus;
use App\Enums\ArticleStatus;
use App\Enums\ArticleType;
use App\Models\Concerns\HasSeo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Article extends Model
{
    use HasFactory, HasSeo, HasUlids;

    protected $fillable = [
        'category_id', 'author_id', 'cover_media_id', 'type', 'title', 'slug', 'excerpt', 'body',
        'status', 'published_at', 'approved_by', 'version', 'planned_at', 'assigned_to',
    ];

    protected function casts(): array
    {
        return [
            'status' => ArticleStatus::class,
            'type' => ArticleType::class,
            'published_at' => 'datetime',
            'planned_at' => 'date',
            'version' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function cover(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'cover_media_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(ArticleVersion::class)->orderByDesc('version');
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'article_products')
            ->using(ArticleProduct::class)
            ->withPivot(['id', 'position'])->orderByPivot('position');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'article_tags')->using(ArticleTag::class);
    }

    /** Artikel yang tampil di website: berstatus terbit dan waktu terbitnya sudah lewat. */
    public function scopeLive(Builder $query): Builder
    {
        return $query->where('status', ArticleStatus::Published)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function isLive(): bool
    {
        return $this->status === ArticleStatus::Published && $this->published_at?->isPast();
    }

    public function isScheduled(): bool
    {
        return $this->status === ArticleStatus::Published && $this->published_at?->isFuture();
    }

    public function publicCategory(): ?Category
    {
        return $this->category?->status === ActiveStatus::Active ? $this->category : null;
    }

    /**
     * Isi artikel ditulis dalam Markdown. HTML mentah dibuang dan link berbahaya
     * (javascript:, data:) diblokir, sehingga aman ditampilkan.
     */
    public function bodyHtml(): string
    {
        return Str::markdown((string) $this->body, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 20,
        ]);
    }

    public function readingMinutes(): int
    {
        return max(1, (int) ceil(str_word_count(strip_tags((string) $this->body)) / 200));
    }
}
