<?php

return [
    // Zona waktu tampilan & input tanggal. Database tetap menyimpan UTC.
    'timezone' => env('SYAHARA_TIMEZONE', 'Asia/Jakarta'),

    // Email kontak yang tampil di halaman /kontak (bisa diganti lewat site_settings).
    'contact_email' => env('SYAHARA_CONTACT_EMAIL'),
];
