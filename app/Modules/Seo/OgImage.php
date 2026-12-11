<?php

namespace App\Modules\Seo;

use Illuminate\Support\Facades\File;

/**
 * Gambar pratinjau 1200×630 untuk dibagikan di WhatsApp/Facebook/X/Telegram, dengan gaya khas Syahara
 * (krem, sinar kuning, maskot, judul tebal-miring). Hasil disimpan di storage/app/public/og agar hanya dibuat sekali.
 */
class OgImage
{
    public const W = 1200;

    public const H = 630;

    public static function supported(): bool
    {
        return function_exists('imagettftext');
    }

    /** Path file PNG (dibuat bila belum ada). $key menentukan nama file cache. */
    public function path(string $key, string $title, ?string $label = null, ?string $footnote = null): string
    {
        $dir = storage_path('app/public/og');
        File::ensureDirectoryExists($dir);
        $file = $dir.'/'.preg_replace('/[^a-z0-9-]/', '', strtolower($key)).'-'.substr(sha1($title.'|'.$label.'|'.$footnote.'|v1'), 0, 12).'.png';
        if (! is_file($file)) {
            $tmp = $file.'.'.getmypid().'.tmp';
            file_put_contents($tmp, $this->render($title, $label, $footnote));
            rename($tmp, $file);
        }

        return $file;
    }

    public function render(string $title, ?string $label = null, ?string $footnote = null): string
    {
        $fonts = resource_path('fonts');
        $display = $fonts.'/PlusJakartaSans_800ExtraBold_Italic.ttf';
        $semi = $fonts.'/PlusJakartaSans_600SemiBold.ttf';
        $bold = $fonts.'/PlusJakartaSans_700Bold.ttf';

        $img = imagecreatetruecolor(self::W, self::H);
        imagealphablending($img, true);
        imagesavealpha($img, true);
        $cream = imagecolorallocate($img, 255, 248, 236);
        $ink = imagecolorallocate($img, 21, 24, 29);
        $orange = imagecolorallocate($img, 249, 115, 22);
        $sun = imagecolorallocate($img, 255, 194, 26);
        $white = imagecolorallocate($img, 255, 255, 255);
        $slate = imagecolorallocate($img, 71, 85, 105);
        $ray = imagecolorallocatealpha($img, 255, 194, 26, 95);
        imagefill($img, 0, 0, $cream);

        // Sinar matahari di belakang maskot.
        [$cx, $cy] = [985, 300];
        for ($a = 0; $a < 360; $a += 18) {
            $r1 = deg2rad($a);
            $r2 = deg2rad($a + 8);
            imagefilledpolygon($img, [$cx, $cy, (int) ($cx + 900 * cos($r1)), (int) ($cy + 900 * sin($r1)), (int) ($cx + 900 * cos($r2)), (int) ($cy + 900 * sin($r2))], $ray);
        }
        // Panel kiri polos agar judul mudah dibaca.
        imagefilledrectangle($img, 0, 0, 680, self::H, $cream);
        for ($x = 680; $x < 840; $x++) {
            $alpha = (int) round(127 * ($x - 680) / 160);
            imageline($img, $x, 0, $x, self::H, imagecolorallocatealpha($img, 255, 248, 236, $alpha));
        }

        $mascot = @imagecreatefrompng(resource_path('images/maskot-og.png'));
        if ($mascot) {
            imagecopy($img, $mascot, 770, 80, 0, 0, imagesx($mascot), imagesy($mascot));
            imagedestroy($mascot);
        }

        // Label kecil (jenis artikel / kategori) berbentuk pil.
        $y = 70;
        if ($label) {
            $label = mb_strimwidth($label, 0, 40, '…');
            $box = imagettfbbox(20, 0, $bold, $label);
            $w = $box[2] - $box[0] + 40;
            imagefilledrectangle($img, 70 + 4, $y + 4, 70 + $w + 4, $y + 48 + 4, $ink);
            imagefilledrectangle($img, 70, $y, 70 + $w, $y + 48, $sun);
            imagerectangle($img, 70, $y, 70 + $w, $y + 48, $ink);
            imagerectangle($img, 71, $y + 1, 70 + $w - 1, $y + 47, $ink);
            imagettftext($img, 20, 0, 90, $y + 33, $ink, $bold, $label);
            $y += 90;
        } else {
            $y += 30;
        }

        // Judul: ukuran menyesuaikan panjang, maksimal 5 baris.
        foreach ([60, 54, 48, 42, 37, 33] as $size) {
            $lines = $this->wrap($title, $display, $size, 650);
            if (count($lines) <= 5 && count($lines) * $size * 1.22 <= 600 - $y - 60) {
                break;
            }
        }
        if (count($lines) > 5) {
            $lines = array_slice($lines, 0, 5);
            $lines[4] = rtrim(mb_strimwidth($lines[4], 0, max(1, mb_strlen($lines[4]) - 1), '')).'…';
        }
        foreach ($lines as $line) {
            $y += (int) ($size * 1.22);
            imagettftext($img, $size, 0, 70, $y, $ink, $display, $line);
        }

        if ($footnote) {
            imagettftext($img, 22, 0, 72, $y + 50, $slate, $semi, mb_strimwidth($footnote, 0, 60, '…'));
        }

        // Pita bawah: nama situs.
        imagefilledrectangle($img, 0, self::H - 70, self::W, self::H, $ink);
        imagefilledrectangle($img, 0, self::H - 76, self::W, self::H - 70, $orange);
        imagettftext($img, 26, 0, 70, self::H - 24, $white, $display, 'SYAHARA');
        $box = imagettfbbox(26, 0, $display, 'SYAHARA ');
        imagettftext($img, 26, 0, 70 + $box[2] - $box[0], self::H - 24, $orange, $display, 'KREATOR');
        $host = parse_url((string) config('app.url'), PHP_URL_HOST) ?: '';
        $box = imagettfbbox(20, 0, $semi, $host);
        imagettftext($img, 20, 0, self::W - 70 - ($box[2] - $box[0]), self::H - 27, $sun, $semi, $host);

        ob_start();
        imagepng($img, null, 8);
        imagedestroy($img);

        return (string) ob_get_clean();
    }

    /** @return list<string> */
    private function wrap(string $text, string $font, int $size, int $maxWidth): array
    {
        $lines = [];
        $line = '';
        foreach (preg_split('/\s+/u', trim($text)) as $word) {
            $try = $line === '' ? $word : $line.' '.$word;
            $box = imagettfbbox($size, 0, $font, $try);
            if ($maxWidth < $box[2] - $box[0] && $line !== '') {
                $lines[] = $line;
                $line = $word;
            } else {
                $line = $try;
            }
        }
        if ($line !== '') {
            $lines[] = $line;
        }

        return $lines;
    }
}
