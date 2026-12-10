<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class AiProvider extends Model
{
    use HasUlids;

    protected $fillable = ['key', 'name', 'status'];
}
