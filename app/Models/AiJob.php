<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class AiJob extends Model
{
    use HasUlids;

    protected $fillable = ['generation_id', 'job_status', 'error_message'];
}
