<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class ResearchCompetitor extends Model
{
    use HasUlids;

    protected $fillable = ['project_id', 'name', 'url', 'notes', 'observed_at'];

    protected function casts(): array
    {
        return ['observed_at' => 'date'];
    }
}
