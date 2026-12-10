<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Relations\Pivot;

/** Pivot artikel–produk dengan id ULID (dibuat otomatis saat attach). */
class ArticleProduct extends Pivot
{
    use HasUlids;

    protected $table = 'article_products';

    public $incrementing = false;

    public $timestamps = false;
}
