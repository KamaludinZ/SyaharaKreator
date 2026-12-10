<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Relations\Pivot;

/** Pivot artikel–tag dengan id ULID (dibuat otomatis saat attach/sync). */
class ArticleTag extends Pivot
{
    use HasUlids;

    protected $table = 'article_tags';

    public $incrementing = false;

    public $timestamps = false;
}
