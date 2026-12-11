<?php

namespace App\Enums;

/**
 * Label toko yang terlihat di halaman marketplace. Diisi admin setelah mengecek
 * halaman toko, dan selalu ditampilkan bersama tanggal ceknya.
 */
enum ShopBadge: string
{
    case Mall = 'mall';
    case OfficialStore = 'official_store';
    case StarPlus = 'star_plus';
    case Star = 'star';

    public function label(): string
    {
        return match ($this) {
            self::Mall => 'Shopee Mall',
            self::OfficialStore => 'Official Store',
            self::StarPlus => 'Star+',
            self::Star => 'Star',
        };
    }

    /** Penjelasan singkat untuk pembaca. */
    public function hint(): string
    {
        return match ($this) {
            self::Mall => 'Toko resmi brand/distributor di Shopee Mall',
            self::OfficialStore => 'Toko resmi brand di marketplace',
            self::StarPlus => 'Penjual dengan label Star+ dari marketplace',
            self::Star => 'Penjual dengan label Star dari marketplace',
        };
    }

    public function isOfficial(): bool
    {
        return in_array($this, [self::Mall, self::OfficialStore], true);
    }
}
