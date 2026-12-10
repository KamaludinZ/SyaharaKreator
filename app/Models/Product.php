<?php

namespace App\Models;

use App\Enums\ActiveStatus;
use App\Enums\PublishStatus;
use App\Models\Concerns\HasSeo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Product extends Model
{
    use HasFactory, HasSeo, HasUlids;

    protected $fillable = ['category_id', 'brand_id', 'name', 'slug', 'summary', 'description', 'image_url', 'status'];

    protected function casts(): array
    {
        return ['status' => PublishStatus::class];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function attributes(): HasMany
    {
        return $this->hasMany(ProductAttribute::class)->orderBy('created_at');
    }

    public function prices(): HasMany
    {
        return $this->hasMany(ProductPrice::class)->latest('checked_at');
    }

    public function latestPrice(): HasOne
    {
        return $this->hasOne(ProductPrice::class)->latestOfMany('checked_at');
    }

    public function sources(): HasMany
    {
        return $this->hasMany(ProductSource::class);
    }

    public function affiliateLinks(): HasMany
    {
        return $this->hasMany(AffiliateLink::class);
    }

    /** Link yang boleh tampil di website: link aktif dan program affiliate-nya aktif. */
    public function activeAffiliateLinks(): HasMany
    {
        return $this->affiliateLinks()
            ->where('status', ActiveStatus::Active)
            ->whereHas('program', fn ($q) => $q->where('status', ActiveStatus::Active));
    }

    /** Kategori yang boleh ditautkan di website (null bila kategorinya nonaktif). */
    public function publicCategory(): ?Category
    {
        return $this->category?->status === ActiveStatus::Active ? $this->category : null;
    }

    public function articles(): BelongsToMany
    {
        return $this->belongsToMany(Article::class, 'article_products')->using(ArticleProduct::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', PublishStatus::Published);
    }
}
