<?php

namespace App\Console\Commands;

use App\Models\SecurityEvent;
use App\Modules\Backup\BackupManager;
use Illuminate\Console\Command;
use Throwable;

/** Pulihkan dari terminal, misalnya bila halaman web tidak bisa dibuka. */
class RestoreCommand extends Command
{
    protected $signature = 'syahara:pulihkan {nama : Nama file backup di storage/app/private/backups} {--force : Tanpa pertanyaan konfirmasi}';

    protected $description = 'Pulihkan database + file media dari file backup (data saat ini akan diganti)';

    public function handle(BackupManager $backups): int
    {
        $name = (string) $this->argument('nama');
        try {
            $manifest = $backups->inspect($backups->path($name));
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->warn("Backup {$name} dibuat {$manifest['created_at']}. SEMUA data saat ini akan diganti.");
        if (! $this->option('force') && ! $this->confirm('Lanjutkan pemulihan?')) {
            return self::FAILURE;
        }

        $safety = $backups->create('sebelum-pulihkan');
        $this->line("Backup pengaman dibuat: {$safety}");
        $backups->restore($name);
        SecurityEvent::create(['type' => SecurityEvent::BACKUP_RESTORED, 'path' => $name]);
        $this->info('Pemulihan selesai.');

        return self::SUCCESS;
    }
}
