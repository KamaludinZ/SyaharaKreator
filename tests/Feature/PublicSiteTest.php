<?php

namespace Tests\Feature;

use App\Models\AffiliateLink;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_and_legal_pages_load(): void
    {
        foreach (['/', '/tentang', '/kontak', '/kebijakan-privasi', '/disclaimer', '/ketentuan'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_only_published_products_are_visible(): void
    {
        $published = Product::factory()->create(['name' => 'Keyboard Terbit']);
        $draft = Product::factory()->draft()->create(['name' => 'Mouse Draf']);

        $this->get('/')->assertSee('Keyboard Terbit')->assertDontSee('Mouse Draf');
        $this->get('/produk/'.$published->slug)->assertOk();
        $this->get('/produk/'.$draft->slug)->assertNotFound();
    }

    public function test_inactive_category_is_hidden(): void
    {
        $category = Category::factory()->create(['status' => 'inactive']);

        $this->get('/kategori/'.$category->slug)->assertNotFound();
    }

    public function test_product_page_shows_price_source_and_affiliate_disclosure(): void
    {
        $link = AffiliateLink::factory()->create();
        $product = $link->product;
        $product->prices()->create(['price' => 250000, 'source' => 'Shopee Toko Resmi', 'checked_at' => now()]);

        $this->get('/produk/'.$product->slug)
            ->assertOk()
            ->assertSee('Rp250.000')
            ->assertSee('Shopee Toko Resmi')
            ->assertSee('rel="sponsored nofollow noopener"', false)
            ->assertSee('Pengungkapan:');
    }

    public function test_inactive_link_is_not_shown(): void
    {
        $link = AffiliateLink::factory()->create(['status' => 'inactive']);

        $this->get('/produk/'.$link->product->slug)->assertOk()->assertDontSee('/go/'.$link->id);
    }

    public function test_sitemap_lists_only_public_urls(): void
    {
        $published = Product::factory()->create();
        $draft = Product::factory()->draft()->create();

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee(route('product.show', $published->slug))
            ->assertDontSee(route('product.show', $draft->slug));
    }

    public function test_robots_blocks_everything_outside_production(): void
    {
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /');
    }
}
