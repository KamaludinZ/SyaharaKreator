<?php

namespace App\Enums;

enum GenerationStatus: string
{
    case Queued = 'queued';
    case Running = 'running';
    case Succeeded = 'succeeded';
    case Refused = 'refused';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Queued => 'Antre',
            self::Running => 'Diproses',
            self::Succeeded => 'Selesai',
            self::Refused => 'Ditolak AI',
            self::Failed => 'Gagal',
        };
    }

    public function isPending(): bool
    {
        return in_array($this, [self::Queued, self::Running], true);
    }
}
