<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Harga selalu disimpan bersama sumber dan waktu pengecekan,
 * supaya website tidak pernah menampilkan harga tanpa asal-usul.
 */
class ProductPrice extends Model
{
    use HasUlids;

    protected $fillable = ['price', 'currency', 'source', 'checked_at'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'checked_at' => 'datetime'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function formatted(): string
    {
        return ($this->currency === 'IDR' ? 'Rp' : $this->currency.' ')
            .number_format((float) $this->price, 0, ',', '.');
    }
}
