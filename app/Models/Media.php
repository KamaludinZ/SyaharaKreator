<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Media extends Model
{
    use HasUlids;

    protected $fillable = ['uploaded_by', 'disk', 'file_path', 'original_name', 'mime_type', 'file_size', 'width', 'height', 'alt_text'];

    protected function casts(): array
    {
        return ['file_size' => 'integer', 'width' => 'integer', 'height' => 'integer'];
    }

    public function url(): string
    {
        return Storage::disk($this->disk)->url($this->file_path);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function humanSize(): string
    {
        return $this->file_size >= 1048576
            ? number_format($this->file_size / 1048576, 1, ',', '.').' MB'
            : number_format($this->file_size / 1024, 0, ',', '.').' KB';
    }
}
