<?php

namespace App\Jobs;

use App\Models\SecurityEvent;
use App\Models\User;
use App\Modules\Backup\BackupManager;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Membuat atau memulihkan backup di latar belakang (bisa makan waktu beberapa menit). */
class RunBackupTask implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public const STATUS_KEY = 'syahara:backup-status';

    public int $tries = 1;

    public int $timeout = 900;

    public function __construct(public string $action, public ?string $name, public ?string $userId) {}

    public static function status(): ?array
    {
        return Cache::get(self::STATUS_KEY);
    }

    public static function setStatus(string $state, string $message): void
    {
        Cache::put(self::STATUS_KEY, ['state' => $state, 'message' => $message, 'at' => now()->getTimestamp()], now()->addDay());
    }

    public function handle(BackupManager $backups): void
    {
        $user = $this->userId ? User::find($this->userId) : null;
        $safety = null;
        try {
            if ($this->action === 'restore') {
                self::setStatus('running', 'Membuat backup pengaman sebelum memulihkan…');
                $safety = $backups->create('sebelum-pulihkan');
                self::setStatus('running', 'Memulihkan '.$this->name.'…');
                $backups->restore((string) $this->name);
                // Catatan dibuat setelah restore agar tidak ikut terhapus.
                SecurityEvent::create(['type' => SecurityEvent::BACKUP_RESTORED, 'email' => $user?->email, 'path' => $this->name]);
                self::setStatus('done', "Berhasil dipulihkan dari {$this->name}. Backup pengaman: {$safety}. Silakan login ulang bila diminta.");
            } else {
                self::setStatus('running', 'Sedang membuat backup…');
                $name = $backups->create();
                SecurityEvent::create(['type' => SecurityEvent::BACKUP_CREATED, 'user_id' => $user?->id, 'email' => $user?->email, 'path' => $name]);
                self::setStatus('done', "Backup selesai: {$name}");
            }
        } catch (Throwable $e) {
            Log::error('Backup '.$this->action.' gagal: '.$e->getMessage());
            self::setStatus('failed', $this->action === 'restore'
                ? 'Pemulihan gagal: '.$e->getMessage().($safety ? " Data sebelum pemulihan tersimpan di {$safety}." : '')
                : 'Backup gagal: '.$e->getMessage());
        }
    }
}
