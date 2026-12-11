<?php

namespace App\Console\Commands;

use App\Models\SecurityEvent;
use App\Modules\Backup\BackupManager;
use Illuminate\Console\Command;

class BackupCommand extends Command
{
    protected $signature = 'syahara:backup {--otomatis : Tandai sebagai backup otomatis dan hapus backup otomatis lama}';

    protected $description = 'Buat backup database + file media ke storage/app/private/backups';

    public function handle(BackupManager $backups): int
    {
        $auto = (bool) $this->option('otomatis');
        $name = $backups->create($auto ? 'otomatis' : '');
        SecurityEvent::create(['type' => SecurityEvent::BACKUP_CREATED, 'path' => $name]);
        $this->info("Backup dibuat: {$name}");

        if ($auto) {
            $removed = $backups->prune(config('syahara.backup.keep'));
            $this->line("{$removed} backup otomatis lama dihapus.");
        }

        return self::SUCCESS;
    }
}
