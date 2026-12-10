<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductAttribute extends Model
{
    use HasUlids;

    protected $fillable = ['attribute_name', 'attribute_value'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
