<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class AiPrompt extends Model
{
    use HasUlids;

    protected $fillable = ['name', 'version', 'template'];

    protected function casts(): array
    {
        return ['version' => 'integer'];
    }
}
