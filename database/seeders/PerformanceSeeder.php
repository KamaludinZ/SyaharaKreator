<?php

namespace Database\Seeders;

use App\Models\AffiliateProgram;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Data besar untuk uji kinerja (JANGAN di production).
 * php artisan db:seed --class=PerformanceSeeder
 * Isi: 40 kategori, 5.000 produk (+spesifikasi, harga, link), 2.000 artikel, 200.000 klik.
 */
class PerformanceSeeder extends Seeder
{
    public function run(): void
    {
        abort_if(app()->isProduction(), 403, 'PerformanceSeeder tidak boleh dijalankan di production.');

        $now = now();
        $owner = User::firstOrCreate(['email' => 'perf-owner@example.test'], [
            'name' => 'Perf Owner', 'password' => 'password-demo-123', 'role' => 'owner', 'status' => 'active',
        ]);
        $program = AffiliateProgram::firstOrCreate(['name' => 'Shopee Affiliate'], [
            'status' => 'active', 'allowed_hosts' => ['shopee.co.id', '*.shopee.co.id', 'shope.ee'],
        ]);

        $cats = [];
        for ($i = 1; $i <= 40; $i++) {
            $cats[] = ['id' => (string) Str::ulid(), 'name' => "[CONTOH] Kategori $i", 'slug' => "perf-kategori-$i", 'status' => 'active', 'position' => $i, 'created_at' => $now, 'updated_at' => $now];
        }
        DB::table('categories')->insert($cats);
        $brands = [];
        for ($i = 1; $i <= 100; $i++) {
            $brands[] = ['id' => (string) Str::ulid(), 'name' => "Brand $i", 'slug' => "perf-brand-$i", 'created_at' => $now, 'updated_at' => $now];
        }
        DB::table('brands')->insert($brands);

        $productIds = [];
        $linkIds = [];
        foreach (array_chunk(range(1, 5000), 500) as $chunk) {
            $products = $attrs = $prices = $links = [];
            foreach ($chunk as $i) {
                $id = (string) Str::ulid();
                $productIds[] = $id;
                $products[] = ['id' => $id, 'category_id' => $cats[$i % 40]['id'], 'brand_id' => $brands[$i % 100]['id'],
                    'name' => "[CONTOH] Produk $i", 'slug' => "perf-produk-$i", 'summary' => 'Ringkasan produk uji.',
                    'status' => $i % 10 === 0 ? 'draft' : 'published', 'created_at' => $now, 'updated_at' => $now];
                foreach (['Berat' => "{$i} g", 'Warna' => 'Hitam', 'Garansi' => '1 tahun'] as $k => $v) {
                    $attrs[] = ['id' => (string) Str::ulid(), 'product_id' => $id, 'attribute_name' => $k, 'attribute_value' => $v, 'created_at' => $now, 'updated_at' => $now];
                }
                for ($p = 0; $p < 3; $p++) {
                    $prices[] = ['id' => (string) Str::ulid(), 'product_id' => $id, 'price' => 100000 + $i * 10 + $p, 'currency' => 'IDR', 'source' => 'Shopee', 'checked_at' => $now->copy()->subDays($p * 20), 'created_at' => $now, 'updated_at' => $now];
                }
                $lid = (string) Str::ulid();
                $linkIds[] = $lid;
                $links[] = ['id' => $lid, 'product_id' => $id, 'program_id' => $program->id, 'affiliate_url' => "https://s.shopee.co.id/perf$i", 'status' => 'active', 'created_at' => $now, 'updated_at' => $now];
            }
            DB::table('products')->insert($products);
            DB::table('product_attributes')->insert($attrs);
            DB::table('product_prices')->insert($prices);
            DB::table('affiliate_links')->insert($links);
        }

        foreach (array_chunk(range(1, 2000), 500) as $chunk) {
            $articles = $pivots = [];
            foreach ($chunk as $i) {
                $id = (string) Str::ulid();
                $articles[] = ['id' => $id, 'category_id' => $cats[$i % 40]['id'], 'author_id' => $owner->id, 'type' => 'guide',
                    'title' => "[CONTOH] Artikel $i", 'slug' => "perf-artikel-$i", 'excerpt' => 'Ringkasan.',
                    'body' => str_repeat("Paragraf uji kinerja nomor $i. ", 200), 'status' => 'published',
                    'published_at' => $now->copy()->subDays($i % 400), 'version' => 1, 'created_at' => $now, 'updated_at' => $now->copy()->subDays($i % 400)];
                foreach ([0, 1, 2] as $k) {
                    $pivots[] = ['id' => (string) Str::ulid(), 'article_id' => $id, 'product_id' => $productIds[($i * 3 + $k) % 5000], 'position' => $k];
                }
            }
            DB::table('articles')->insert($articles);
            DB::table('article_products')->insert($pivots);
        }

        foreach (range(1, 40) as $batch) {
            $clicks = [];
            for ($c = 0; $c < 5000; $c++) {
                $clicks[] = ['id' => (string) Str::ulid(), 'affiliate_link_id' => $linkIds[random_int(0, 4999)],
                    'clicked_at' => $now->copy()->subMinutes(random_int(0, 60 * 24 * 85))];
            }
            DB::table('affiliate_clicks')->insert($clicks);
        }
    }
}
