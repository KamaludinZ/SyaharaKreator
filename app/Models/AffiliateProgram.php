<?php

namespace App\Models;

use App\Enums\ActiveStatus;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AffiliateProgram extends Model
{
    use HasFactory, HasUlids;

    protected $fillable = ['name', 'status', 'terms_url', 'allowed_hosts'];

    protected function casts(): array
    {
        return ['status' => ActiveStatus::class, 'allowed_hosts' => 'array'];
    }

    public function links(): HasMany
    {
        return $this->hasMany(AffiliateLink::class, 'program_id');
    }
}
