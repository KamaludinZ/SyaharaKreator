<?php

namespace App\Models;

use App\Enums\ConversionStatus;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Komisi yang DILAPORKAN oleh program affiliate (dimasukkan manual dari laporan resmi).
 * Jangan pernah mengisi tabel ini dari perkiraan atau dari jumlah klik.
 */
class AffiliateConversion extends Model
{
    use HasUlids;

    protected $fillable = ['program_id', 'order_reference', 'order_value', 'commission', 'status', 'reported_at', 'note', 'created_by'];

    protected function casts(): array
    {
        return [
            'status' => ConversionStatus::class,
            'order_value' => 'decimal:2',
            'commission' => 'decimal:2',
            'reported_at' => 'date',
        ];
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(AffiliateProgram::class, 'program_id');
    }
}
