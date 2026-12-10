<?php

namespace App\Enums;

/** Status komisi sesuai laporan resmi program affiliate. */
enum ConversionStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Paid = 'paid';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu',
            self::Approved => 'Disetujui',
            self::Paid => 'Dibayar',
            self::Rejected => 'Ditolak/batal',
        };
    }
}
