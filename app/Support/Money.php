<?php

namespace App\Support;

class Money
{
    public static function idr(float|int|string|null $value): string
    {
        return 'Rp'.number_format((float) $value, 0, ',', '.');
    }
}
