<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompareTest extends TestCase
{
    use RefreshDatabase;

    private function product(Category $category, string $name, array $attrs = []): Product
    {
        $p = Product::factory()->create(['category_id' => $category->id, 'name' => $name, 'slug' => str($name)->slug()->value()]);
        $p->prices()->create(['price' => 250000, 'currency' => 'IDR', 'source' => 'Shopee', 'checked_at' => now()->subDay()]);
        foreach ($attrs as $k => $v) {
            $p->attributes()->create(['attribute_name' => $k, 'attribute_value' => $v]);
        }

        return $p;
    }

    public function test_compare_marks_different_rows_and_offers_remove_and_add(): void
    {
        $cat = Category::factory()->create();
        $a = $this->product($cat, 'Headset Alfa', ['Warna' => 'Hitam', 'Berat' => '200 g']);
        $b = $this->product($cat, 'Headset Beta', ['Warna' => 'hitam', 'Berat' => '250 g']);
        $c = $this->product($cat, 'Headset Gamma');
        $draft = Product::factory()->draft()->create(['category_id' => $cat->id, 'name' => 'Headset Rahasia']);

        $res = $this->get('/bandingkan?p[]=headset-alfa&p[]=headset-beta')->assertOk();

        // Hanya "Berat" yang berbeda; "Warna" sama (huruf besar/kecil diabaikan).
        $res->assertSee('2 produk · 1 spesifikasi berbeda')
            ->assertSee('Hanya yang berbeda')
            ->assertSee('Hapus Headset Alfa dari perbandingan')
            // Saran tambahan hanya produk terbit dari kategori yang sama.
            ->assertSee('Tambahkan pembanding')->assertSee('Headset Gamma')->assertDontSee('Headset Rahasia')
            ->assertSee('Bagikan perbandingan ini')
            ->assertSee('dicek', false);
    }

    public function test_empty_compare_page_guides_the_reader(): void
    {
        $cat = Category::factory()->create(['name' => 'Kipas Angin']);
        $one = $this->product($cat, 'Kipas Satu');
        $this->product($cat, 'Kipas Dua');

        $this->get('/bandingkan')->assertOk()
            ->assertSee('Pilih minimal 2 produk')->assertSee('Mulai dari kategori')->assertSee('Kipas Angin');

        $this->get('/bandingkan?p[]='.$one->slug)->assertOk()
            ->assertSee('Sudah dipilih')->assertSee('Kipas Dua')->assertSee('+ Tambah');
    }

    public function test_product_page_offers_similar_products_to_compare(): void
    {
        $cat = Category::factory()->create();
        $a = $this->product($cat, 'Blender Alfa');
        $this->product($cat, 'Blender Beta');
        $other = $this->product(Category::factory()->create(), 'Setrika Lain');

        $this->get('/produk/'.$a->slug)->assertOk()
            ->assertSee('Bandingkan dengan produk serupa')
            ->assertSee('Blender Beta')->assertDontSee('Setrika Lain')
            ->assertSee('value="'.$a->slug.'"', false);

        // Produk tanpa pembanding tidak menampilkan bagian ini.
        $this->get('/produk/'.$other->slug)->assertOk()->assertDontSee('Bandingkan dengan produk serupa');
    }
}
