<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Redirect extends Model
{
    use HasUlids;

    protected $fillable = ['old_path', 'new_path', 'status_code'];

    /** Simpan path dalam bentuk "/a/b" tanpa domain, query, atau garis miring di akhir. */
    public static function normalize(string $path): string
    {
        $path = parse_url($path, PHP_URL_PATH) ?: '/';

        return '/'.trim($path, '/');
    }

    /** Catat redirect 301 saat alamat sebuah halaman berubah. */
    public static function record(string $oldPath, string $newPath): void
    {
        $old = static::normalize($oldPath);
        $new = static::normalize($newPath);

        if ($old === $new) {
            return;
        }

        // Alamat baru tidak boleh tetap dialihkan; redirect lama yang menuju $old diarahkan langsung ke $new (hindari rantai).
        static::where('old_path', $new)->delete();
        static::where('new_path', $old)->update(['new_path' => $new]);
        static::updateOrCreate(['old_path' => $old], ['new_path' => $new, 'status_code' => 301]);
    }
}
