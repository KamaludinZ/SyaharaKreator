<?php

namespace Database\Seeders;

use App\Enums\ActiveStatus;
use App\Enums\PublishStatus;
use App\Enums\UserRole;
use App\Models\AffiliateProgram;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Data CONTOH untuk mencoba aplikasi di komputer lokal.
 * Jangan dijalankan di production: produk & harga di sini fiktif.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('DemoSeeder tidak boleh dijalankan di production.');

            return;
        }

        $this->call(DatabaseSeeder::class);

        User::firstOrCreate(['email' => 'owner@example.test'], [
            'name' => 'Owner Demo', 'password' => 'password-demo-123', 'role' => UserRole::Owner, 'status' => ActiveStatus::Active,
        ]);

        $program = AffiliateProgram::where('name', 'Shopee Affiliate')->first();
        $brand = Brand::firstOrCreate(['slug' => 'merek-contoh'], ['name' => 'Merek Contoh']);

        foreach (['Aksesori Laptop' => 'aksesori-laptop', 'Peralatan Dapur' => 'peralatan-dapur', 'Perawatan Diri' => 'perawatan-diri'] as $name => $slug) {
            $category = Category::firstOrCreate(['slug' => $slug], ['name' => $name, 'description' => "[CONTOH] Kategori $name."]);

            foreach (range(1, 3) as $i) {
                $product = Product::firstOrCreate(['slug' => "$slug-contoh-$i"], [
                    'name' => "[CONTOH] $name $i",
                    'category_id' => $category->id,
                    'brand_id' => $brand->id,
                    'summary' => 'Produk contoh untuk uji tampilan. Bukan data asli.',
                    'status' => PublishStatus::Published,
                ]);
                $product->prices()->firstOrCreate(['source' => 'Data contoh'], ['price' => 100000 * $i, 'checked_at' => now()]);
                $product->affiliateLinks()->firstOrCreate(['program_id' => $program->id], [
                    'affiliate_url' => 'https://shopee.co.id/', 'status' => ActiveStatus::Active,
                ]);
            }
        }
    }
}
