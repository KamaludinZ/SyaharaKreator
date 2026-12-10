<?php

namespace App\Enums;

enum UserRole: string
{
    case Owner = 'owner';
    case Admin = 'admin';
    case Editor = 'editor';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Pemilik',
            self::Admin => 'Admin',
            self::Editor => 'Editor',
        };
    }

    /** Owner dan admin boleh mengelola katalog, affiliate, dan pengaturan. */
    public function canManageCatalog(): bool
    {
        return in_array($this, [self::Owner, self::Admin], true);
    }
}
