<?php

namespace Database\Seeders;

use App\Enums\ActiveStatus;
use App\Enums\PublishStatus;
use App\Enums\UserRole;
use App\Models\AffiliateProgram;
use App\Models\Article;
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
        // Akun editor untuk mencoba pembatasan hak akses.
        User::firstOrCreate(['email' => 'editor@example.test'], [
            'name' => 'Editor Demo', 'password' => 'password-demo-123', 'role' => UserRole::Editor, 'status' => ActiveStatus::Active,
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

            $article = Article::firstOrCreate(['slug' => "panduan-$slug-contoh"], [
                'title' => "[CONTOH] Panduan Memilih $name",
                'type' => 'guide',
                'category_id' => $category->id,
                'author_id' => User::where('email', 'owner@example.test')->value('id'),
                'excerpt' => 'Artikel contoh untuk uji tampilan. Bukan konten asli.',
                'body' => "## Apa yang perlu diperhatikan\n\nIni artikel **contoh**. Isi asli ditulis dan diperiksa manusia.\n\n- Poin pertama\n- Poin kedua\n\nLihat juga [kategori $name](/kategori/$slug).",
                'status' => 'published',
                'published_at' => now()->subDay(),
            ]);
            $article->products()->syncWithoutDetaching(
                Product::where('category_id', $category->id)->pluck('id')
                    ->mapWithKeys(fn ($id, $i) => [$id => ['position' => $i]])->all()
            );
        }
    }
}
