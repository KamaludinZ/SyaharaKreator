<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClickDailyStat extends Model
{
    use HasUlids;

    protected $fillable = ['date', 'link_id', 'clicks'];

    protected function casts(): array
    {
        // Kolom 'date' sengaja tidak di-cast agar tersimpan sebagai Y-m-d di semua database.
        return ['clicks' => 'integer'];
    }

    public function link(): BelongsTo
    {
        return $this->belongsTo(AffiliateLink::class, 'link_id');
    }
}
