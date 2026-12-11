<?php

namespace App\Models;

use App\Enums\ActiveStatus;
use App\Enums\ShopBadge;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AffiliateLink extends Model
{
    use HasFactory, HasUlids;

    protected $fillable = ['product_id', 'program_id', 'label', 'shop_name', 'shop_badge', 'shop_checked_at', 'price', 'price_checked_at', 'affiliate_url', 'status', 'checked_at'];

    protected function casts(): array
    {
        return [
            'status' => ActiveStatus::class,
            'checked_at' => 'datetime',
            'shop_badge' => ShopBadge::class,
            'shop_checked_at' => 'datetime',
            'price' => 'decimal:2',
            'price_checked_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(AffiliateProgram::class, 'program_id');
    }

    public function clicks(): HasMany
    {
        return $this->hasMany(AffiliateClick::class);
    }

    /** Nama yang tampil untuk pembaca: nama toko, label tombol, atau nama program. */
    public function displayName(): string
    {
        return $this->shop_name ?: ($this->label ?: $this->program->name);
    }

    public function formattedPrice(): ?string
    {
        return $this->price === null ? null : 'Rp'.number_format((float) $this->price, 0, ',', '.');
    }
}
