<?php

namespace App\Support;

class Money
{
    /**
     * Format nilai decimal (string dari database) menjadi Rupiah tanpa melalui float,
     * misalnya "1234567.50" → "Rp1.234.568".
     */
    public static function idr(string|int|float|null $value): string
    {
        // SUM() bisa mengembalikan float di SQLite; ubah ke string 2 desimal dulu.
        $value = is_float($value) ? sprintf('%.2f', $value) : trim((string) ($value ?? '0'));
        $negative = str_starts_with($value, '-');
        [$int, $frac] = array_pad(explode('.', ltrim($value, '-+')), 2, '0');
        $int = ltrim($int, '0') ?: '0';

        // Pembulatan ke rupiah terdekat.
        if ((int) substr(str_pad($frac, 1, '0'), 0, 1) >= 5) {
            $int = self::incrementString($int);
        }

        $grouped = strrev(implode('.', str_split(strrev($int), 3)));

        return ($negative && $int !== '0' ? '-' : '').'Rp'.$grouped;
    }

    private static function incrementString(string $digits): string
    {
        $i = strlen($digits) - 1;
        while ($i >= 0 && $digits[$i] === '9') {
            $digits[$i] = '0';
            $i--;
        }

        return $i < 0 ? '1'.$digits : substr_replace($digits, (string) ((int) $digits[$i] + 1), $i, 1);
    }
}
