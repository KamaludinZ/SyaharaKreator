<?php

namespace App\Models;

use App\Enums\ActiveStatus;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ResearchProject extends Model
{
    use HasUlids;

    protected $fillable = ['name', 'niche', 'status', 'notes', 'created_by'];

    protected function casts(): array
    {
        return ['status' => ActiveStatus::class];
    }

    public function keywords(): HasMany
    {
        return $this->hasMany(ResearchKeyword::class, 'project_id');
    }

    public function results(): HasMany
    {
        return $this->hasMany(ResearchResult::class, 'project_id');
    }

    public function competitors(): HasMany
    {
        return $this->hasMany(ResearchCompetitor::class, 'project_id');
    }
}
