<?php

namespace App\Enums;

/**
 * Alur artikel: Draf → Menunggu review → Terbit (atau Terjadwal) → Arsip.
 * Hanya owner/admin yang boleh menerbitkan (persetujuan manusia).
 */
enum ArticleStatus: string
{
    case Draft = 'draft';
    case Review = 'review';
    case Published = 'published';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Review => 'Menunggu review',
            self::Published => 'Terbit',
            self::Archived => 'Arsip',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Draft => 'bg-amber-100 text-amber-800',
            self::Review => 'bg-blue-100 text-blue-800',
            self::Published => 'bg-green-100 text-green-800',
            self::Archived => 'bg-slate-200 text-slate-700',
        };
    }
}
