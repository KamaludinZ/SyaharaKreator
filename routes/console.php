<?php

use Illuminate\Support\Facades\Schedule;

// Jadwal otomatis (dijalankan oleh container "scheduler").
Schedule::command('syahara:rekap-klik')->dailyAt('01:10')->timezone(config('syahara.timezone'))->withoutOverlapping();
Schedule::command('syahara:ai-bersihkan')->everyTenMinutes()->withoutOverlapping();
