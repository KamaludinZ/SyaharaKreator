<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiModel extends Model
{
    use HasUlids;

    protected $fillable = ['provider_id', 'model_name', 'input_price_per_mtok', 'output_price_per_mtok', 'capabilities'];

    protected function casts(): array
    {
        return ['capabilities' => 'array'];
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(AiProvider::class);
    }
}
