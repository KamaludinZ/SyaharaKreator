<?php

namespace App\Models;

use App\Enums\SourceType;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductSource extends Model
{
    use HasUlids;

    protected $fillable = ['source_url', 'source_type', 'checked_at'];

    protected function casts(): array
    {
        return ['source_type' => SourceType::class, 'checked_at' => 'datetime'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
