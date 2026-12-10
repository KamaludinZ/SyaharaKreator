<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class ResearchKeyword extends Model
{
    use HasUlids;

    public const INTENTS = [
        'informational' => 'Informasional',
        'commercial' => 'Komersial',
        'transactional' => 'Transaksional',
        'navigational' => 'Navigasional',
    ];

    protected $fillable = ['project_id', 'keyword', 'search_intent', 'search_volume', 'difficulty', 'source', 'measured_at'];

    protected function casts(): array
    {
        return ['measured_at' => 'date', 'search_volume' => 'integer', 'difficulty' => 'integer'];
    }
}
