<?php

namespace Database\Seeders;

use App\Enums\ActiveStatus;
use App\Models\AffiliateProgram;
use Illuminate\Database\Seeder;

/**
 * Seeder production: hanya data konfigurasi, TIDAK ada produk/harga contoh.
 * Untuk data contoh di komputer lokal, jalankan: php artisan db:seed --class=DemoSeeder
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        AffiliateProgram::firstOrCreate(['name' => 'Shopee Affiliate'], [
            'status' => ActiveStatus::Active,
            'terms_url' => 'https://affiliate.shopee.co.id/',
            'allowed_hosts' => ['shopee.co.id', '*.shopee.co.id', 'shope.ee'],
        ]);
    }
}
