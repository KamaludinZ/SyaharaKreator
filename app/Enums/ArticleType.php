<?php

namespace App\Enums;

/** Jenis konten sesuai rencana editorial (dokumen bagian 7.4). */
enum ArticleType: string
{
    case Pillar = 'pillar';
    case Guide = 'guide';
    case Comparison = 'comparison';
    case Recommendation = 'recommendation';
    case Review = 'review';

    public function label(): string
    {
        return match ($this) {
            self::Pillar => 'Artikel pilar',
            self::Guide => 'Panduan pembelian',
            self::Comparison => 'Perbandingan',
            self::Recommendation => 'Rekomendasi',
            self::Review => 'Ulasan produk',
        };
    }
}
