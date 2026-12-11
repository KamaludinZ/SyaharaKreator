<?php

use App\Models\SecurityEvent;
use App\Modules\Monitoring\SystemHealth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

// Jadwal otomatis (dijalankan oleh container "scheduler").
Schedule::command('syahara:rekap-klik')->dailyAt('01:10')->timezone(config('syahara.timezone'))->withoutOverlapping();
Schedule::command('syahara:ai-bersihkan')->everyTenMinutes()->withoutOverlapping();
// Tanda "penjadwal masih hidup" untuk halaman Monitoring Sistem.
Schedule::call(fn () => Cache::forever(SystemHealth::HEARTBEAT_KEY, now()->getTimestamp()))->everyMinute()->name('syahara:heartbeat');
// Backup otomatis harian (database + file media), menyimpan beberapa file terakhir.
Schedule::command('syahara:backup --otomatis')->dailyAt('02:30')->timezone(config('syahara.timezone'))->withoutOverlapping();
// Hapus catatan keamanan yang lebih tua dari 90 hari.
Schedule::command('model:prune', ['--model' => [SecurityEvent::class]])->daily();
