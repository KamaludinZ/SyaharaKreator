<?php

namespace App\Console\Commands;

use App\Models\SecurityEvent;
use App\Modules\Backup\BackupManager;
use Illuminate\Console\Command;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Dijalankan otomatis oleh container "app" setiap kali deploy/redeploy (lihat docker/entrypoint.sh).
 *
 * 1. Menunggu database siap (berguna saat server baru menyala).
 * 2. Jika ada migrasi baru DAN database sudah berisi data, buat backup dulu.
 * 3. Jalankan migrasi dengan kunci (--isolated) agar tidak pernah berjalan dua kali bersamaan.
 *
 * Jika backup gagal, migrasi TIDAK dijalankan dan perintah gagal, supaya data lama tidak berisiko.
 */
class SafeMigrate extends Command
{
    protected $signature = 'syahara:migrasi-aman
        {--tunggu=60 : Berapa detik menunggu database siap}
        {--tanpa-backup : Lewati backup sebelum migrasi (tidak disarankan)}';

    protected $description = 'Tunggu database, backup bila ada migrasi baru, lalu jalankan migrasi dengan aman';

    public function handle(Migrator $migrator, BackupManager $backups): int
    {
        if (! $this->waitForDatabase((int) $this->option('tunggu'))) {
            $this->error('Database belum bisa dihubungi. Cek DB_HOST, DB_DATABASE, DB_USERNAME, DB_PASSWORD dan service postgres.');

            return self::FAILURE;
        }

        $pending = $this->pendingMigrations($migrator);

        if ($pending === []) {
            $this->info('Database sudah terbaru, tidak ada migrasi baru.');

            return self::SUCCESS;
        }

        $this->line(count($pending).' migrasi baru: '.implode(', ', $pending));

        // Backup hanya bila database sudah pernah dipakai (bukan deploy pertama yang masih kosong).
        if (! $this->option('tanpa-backup') && $migrator->repositoryExists() && $migrator->getRepository()->getRan() !== []) {
            try {
                $name = $backups->create('otomatis-sebelum-migrasi');
                SecurityEvent::create(['type' => SecurityEvent::BACKUP_CREATED, 'path' => $name]);
                $this->info("Backup sebelum migrasi dibuat: {$name}");
            } catch (Throwable $e) {
                $this->error('Backup sebelum migrasi GAGAL, migrasi dibatalkan agar data aman: '.$e->getMessage());

                return self::FAILURE;
            }
        }

        return $this->call('migrate', ['--force' => true, '--isolated' => true]);
    }

    private function waitForDatabase(int $seconds): bool
    {
        $deadline = microtime(true) + max(0, $seconds);

        do {
            try {
                DB::connection()->getPdo();

                return true;
            } catch (Throwable $e) {
                $this->line('Menunggu database... ('.class_basename($e).')');
                DB::purge();
                sleep(2);
            }
        } while (microtime(true) < $deadline);

        return false;
    }

    /** @return list<string> nama migrasi yang belum dijalankan */
    private function pendingMigrations(Migrator $migrator): array
    {
        $files = $migrator->getMigrationFiles([database_path('migrations'), ...$migrator->paths()]);
        $ran = $migrator->repositoryExists() ? $migrator->getRepository()->getRan() : [];

        return array_values(array_diff(array_keys($files), $ran));
    }
}
