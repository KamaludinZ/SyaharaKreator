<?php

namespace App\Http\Controllers\Studio;

use App\Http\Controllers\Controller;
use App\Models\SecurityEvent;
use App\Modules\Backup\BackupManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

/** Unduh & unggah file backup (hanya owner, dicek lewat middleware can:manage-users). */
class BackupFileController extends Controller
{
    public function download(Request $request, string $name, BackupManager $backups): BinaryFileResponse
    {
        try {
            $path = $backups->path($name);
        } catch (Throwable) {
            abort(404);
        }
        SecurityEvent::record(SecurityEvent::BACKUP_DOWNLOADED, $request, $request->user()->email);

        return response()->download($path, $name, ['Content-Type' => 'application/zip']);
    }

    public function upload(Request $request, BackupManager $backups): RedirectResponse
    {
        $request->validate([
            'backup' => ['required', 'file', 'extensions:zip', 'max:51200'],
        ], [
            'backup.max' => 'File terlalu besar (maks. 50 MB). Untuk file lebih besar, salin langsung ke folder storage/app/private/backups di server.',
            'backup.extensions' => 'Pilih file backup berformat .zip.',
        ]);

        try {
            $backups->inspect($request->file('backup')->getRealPath());
        } catch (Throwable $e) {
            return back()->with('error', 'File tidak bisa dipakai: '.$e->getMessage());
        }

        $name = 'syahara-backup-'.now()->utc()->format('Ymd-His').'-unggahan.zip';
        $request->file('backup')->move($backups->directory(), $name);

        return back()->with('status', "Backup diunggah sebagai {$name}. Anda bisa memulihkannya dari daftar di bawah.");
    }
}
