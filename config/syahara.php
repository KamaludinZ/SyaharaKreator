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

    // Shopee Affiliate Open API (opsional) untuk "Isi otomatis dari link" di formulir produk.
    // App ID & Secret didapat dari dashboard Shopee Affiliate (menu Open API). Jangan simpan di repo.
    'shopee_affiliate' => [
        'app_id' => env('SHOPEE_AFFILIATE_APP_ID'),
        'secret' => env('SHOPEE_AFFILIATE_SECRET'),
        'endpoint' => env('SHOPEE_AFFILIATE_ENDPOINT', 'https://open-api.affiliate.shopee.co.id/graphql'),
    ],

    // Zona waktu tampilan & input tanggal. Database tetap menyimpan UTC.
    'timezone' => env('SYAHARA_TIMEZONE', 'Asia/Jakarta'),

    // Email kontak yang tampil di halaman /kontak (bisa diganti lewat site_settings).
    'contact_email' => env('SYAHARA_CONTACT_EMAIL'),
];
