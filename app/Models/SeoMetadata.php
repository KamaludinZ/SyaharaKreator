<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class SeoMetadata extends Model
{
    use HasUlids;

    protected $table = 'seo_metadata';

    protected $fillable = ['meta_title', 'meta_description', 'canonical_url', 'focus_keyword', 'noindex'];

    protected function casts(): array
    {
        return ['noindex' => 'boolean'];
    }

    public function entity(): MorphTo
    {
        return $this->morphTo();
    }
}
