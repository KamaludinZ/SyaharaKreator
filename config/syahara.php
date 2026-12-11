<?php

return [
    // Captcha di halaman login. Hanya matikan untuk uji otomatis lokal (CAPTCHA_ENABLED=false).
    'captcha' => [
        'enabled' => (bool) env('CAPTCHA_ENABLED', true),
    ],

    // Backup: disimpan di storage/app/private/backups. Backup otomatis harian menyimpan N file terakhir.
    'backup' => [
        'keep' => (int) env('BACKUP_KEEP', 7),
    ],

    // Zona waktu tampilan & input tanggal. Database tetap menyimpan UTC.
    'timezone' => env('SYAHARA_TIMEZONE', 'Asia/Jakarta'),

    // Email kontak yang tampil di halaman /kontak (bisa diganti lewat site_settings).
    'contact_email' => env('SYAHARA_CONTACT_EMAIL'),
];
