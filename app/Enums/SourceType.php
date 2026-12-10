<?php

namespace App\Enums;

enum SourceType: string
{
    case Marketplace = 'marketplace';
    case Official = 'official';
    case Review = 'review';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::Marketplace => 'Halaman marketplace',
            self::Official => 'Situs resmi brand',
            self::Review => 'Ulasan pihak ketiga',
            self::Manual => 'Input manual',
        };
    }
}
