<?php

namespace App\Livewire\Studio;

use App\Jobs\RunBackupTask;
use App\Livewire\Concerns\HasNotice;
use App\Models\SecurityEvent;
use App\Modules\Backup\BackupManager;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Throwable;

/** Backup & restore. Hanya pemilik (owner): backup berisi seluruh data, termasuk akun. */
#[Layout('layouts.studio')]
#[Title('Backup & Restore')]
class Backups extends Component
{
    use HasNotice;

    /** Backup yang sedang dipilih untuk dipulihkan. */
    public ?string $restoreName = null;

    public string $confirmText = '';

    public string $password = '';

    public function boot(): void
    {
        Gate::authorize('manage-users');
    }

    private function busy(): bool
    {
        $s = RunBackupTask::status();

        return $s && $s['state'] === 'running' && now()->getTimestamp() - $s['at'] < 1800;
    }

    public function create(): void
    {
        if ($this->busy()) {
            $this->notify('Masih ada proses backup/pemulihan yang berjalan. Tunggu hingga selesai.', 'error');

            return;
        }
        RunBackupTask::setStatus('running', 'Backup dimasukkan ke antrean…');
        RunBackupTask::dispatch('create', null, auth()->id());
        $this->notify('Backup sedang dibuat di latar belakang. Status tampil di bawah.');
    }

    public function askRestore(string $name, BackupManager $backups): void
    {
        try {
            $backups->inspect($backups->path($name));
        } catch (Throwable $e) {
            $this->notify($e->getMessage(), 'error');

            return;
        }
        $this->restoreName = $name;
        $this->reset('confirmText', 'password');
        $this->resetErrorBag();
    }

    public function cancelRestore(): void
    {
        $this->reset('restoreName', 'confirmText', 'password');
    }

    public function restore(BackupManager $backups): void
    {
        $this->validate([
            'confirmText' => ['required', 'in:PULIHKAN'],
            'password' => ['required', 'string'],
        ], [
            'confirmText.in' => 'Ketik PULIHKAN (huruf besar) untuk melanjutkan.',
            'confirmText.required' => 'Ketik PULIHKAN untuk melanjutkan.',
            'password.required' => 'Masukkan password Anda.',
        ]);

        if (! Hash::check($this->password, auth()->user()->password)) {
            $this->addError('password', 'Password salah.');
            SecurityEvent::record(SecurityEvent::LOGIN_FAILED, request(), auth()->user()->email);

            return;
        }
        if ($this->busy()) {
            $this->notify('Masih ada proses backup/pemulihan yang berjalan.', 'error');

            return;
        }

        $name = (string) $this->restoreName;
        $backups->path($name); // validasi nama
        RunBackupTask::setStatus('running', 'Pemulihan dimasukkan ke antrean…');
        RunBackupTask::dispatch('restore', $name, auth()->id());
        $this->reset('restoreName', 'confirmText', 'password');
        $this->notify('Pemulihan sedang berjalan. Jangan mengubah data sampai selesai.');
    }

    public function delete(string $name, BackupManager $backups): void
    {
        try {
            $backups->delete($name);
            SecurityEvent::record(SecurityEvent::BACKUP_DELETED, request(), auth()->user()->email);
            $this->notify("Backup {$name} dihapus.");
        } catch (Throwable $e) {
            $this->notify($e->getMessage(), 'error');
        }
    }

    public function render(BackupManager $backups)
    {
        $list = $backups->list();
        $free = @disk_free_space($backups->directory());

        return view('livewire.studio.backups', [
            'backups' => $list,
            'status' => RunBackupTask::status(),
            'totalSize' => $list->sum('size'),
            'free' => $free ?: null,
        ]);
    }
}
