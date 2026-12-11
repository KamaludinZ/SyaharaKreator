<?php

namespace App\Modules\Security;

use Illuminate\Contracts\Session\Session;

/**
 * Captcha gambar sederhana yang dibuat sendiri di server (tanpa layanan luar, tanpa cookie pihak ketiga).
 * - Kode 5 karakter tanpa huruf/angka yang mirip (0/O, 1/I/L).
 * - Disimpan di session sebagai hash, berlaku 5 menit, dan hanya bisa dipakai SEKALI (benar atau salah).
 */
class Captcha
{
    public const SESSION_KEY = 'captcha';

    public const TTL_SECONDS = 300;

    private const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public function __construct(private Session $session) {}

    /** Aktif bila diizinkan konfigurasi DAN ekstensi GD tersedia (tanpa GD gambar tidak bisa dibuat). */
    public static function enabled(): bool
    {
        return (bool) config('syahara.captcha.enabled', true) && self::supported();
    }

    public static function supported(): bool
    {
        return function_exists('imagecreatetruecolor');
    }

    /** Buat kode baru dan simpan hash-nya di session. */
    public function generate(int $length = 5): string
    {
        $code = '';
        for ($i = 0; $i < $length; $i++) {
            $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }
        $this->put($code);

        return $code;
    }

    public function put(string $code): void
    {
        $this->session->put(self::SESSION_KEY, [
            'hash' => hash_hmac('sha256', strtoupper($code), (string) config('app.key')),
            'expires' => now()->addSeconds(self::TTL_SECONDS)->getTimestamp(),
        ]);
    }

    /** Cek jawaban. Kode langsung dihapus agar tidak bisa dicoba berulang. */
    public function check(?string $input): bool
    {
        $data = $this->session->pull(self::SESSION_KEY);
        if (! is_array($data) || ($data['expires'] ?? 0) < now()->getTimestamp() || ! is_string($input)) {
            return false;
        }
        $normalized = strtoupper(preg_replace('/\s+/', '', $input));

        return hash_equals($data['hash'], hash_hmac('sha256', $normalized, (string) config('app.key')));
    }

    /** Gambar PNG berisi kode, dengan derau agar sulit dibaca mesin. Butuh ekstensi GD. */
    public function png(string $code): string
    {
        $w = 200;
        $h = 64;
        $img = imagecreatetruecolor($w, $h);
        imagefill($img, 0, 0, imagecolorallocate($img, 255, 248, 236));

        // Garis & titik derau.
        for ($i = 0; $i < 7; $i++) {
            $c = imagecolorallocate($img, random_int(150, 230), random_int(120, 200), random_int(60, 160));
            imagesetthickness($img, random_int(1, 2));
            imageline($img, random_int(0, $w), random_int(0, $h), random_int(0, $w), random_int(0, $h), $c);
        }
        for ($i = 0; $i < 350; $i++) {
            imagesetpixel($img, random_int(0, $w - 1), random_int(0, $h - 1), imagecolorallocate($img, random_int(100, 220), random_int(100, 220), random_int(100, 220)));
        }

        // Setiap huruf digambar kecil, lalu diperbesar dan diputar acak.
        $x = 14;
        foreach (str_split($code) as $char) {
            $glyph = imagecreatetruecolor(12, 16);
            $bg = imagecolorallocate($glyph, 255, 0, 255);
            imagefill($glyph, 0, 0, $bg);
            imagecolortransparent($glyph, $bg);
            $ink = imagecolorallocate($glyph, random_int(10, 60), random_int(10, 40), random_int(20, 60));
            imagestring($glyph, 5, 2, 0, $char, $ink);

            $size = random_int(34, 42);
            $scaled = imagescale($glyph, (int) round($size * 0.75), $size, IMG_NEAREST_NEIGHBOUR);
            imagesetinterpolation($scaled, IMG_NEAREST_NEIGHBOUR);
            $rotated = imagerotate($scaled, random_int(-22, 22), $bg);
            imagecolortransparent($rotated, $bg);
            imagecopy($img, $rotated, $x, random_int(2, max(3, $h - imagesy($rotated) - 2)), 0, 0, imagesx($rotated), imagesy($rotated));
            $x += random_int(31, 37);

            imagedestroy($glyph);
            imagedestroy($scaled);
            imagedestroy($rotated);
        }

        // Satu garis melintang di atas huruf.
        imagesetthickness($img, 2);
        imageline($img, 0, random_int(20, 44), $w, random_int(20, 44), imagecolorallocate($img, 249, 115, 22));

        ob_start();
        imagepng($img);
        imagedestroy($img);

        return (string) ob_get_clean();
    }
}
