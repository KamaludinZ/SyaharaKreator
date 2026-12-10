<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Satu klik tautan keluar. Klik BUKAN transaksi/konversi. */
class AffiliateClick extends Model
{
    use HasUlids;

    public $timestamps = false;

    protected $fillable = ['affiliate_link_id', 'article_id', 'referrer', 'clicked_at'];

    protected function casts(): array
    {
        return ['clicked_at' => 'datetime'];
    }

    public function link(): BelongsTo
    {
        return $this->belongsTo(AffiliateLink::class, 'affiliate_link_id');
    }
}
