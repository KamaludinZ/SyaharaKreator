<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Article;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class SeoShareTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        File::deleteDirectory(storage_path('app/public/og'));
        parent::tearDown();
    }

    public function test_og_images_are_generated_for_live_content_only(): void
    {
        $article = Article::factory()->published()->create(['title' => 'Cara Memilih Laptop Stand']);
        $draft = Article::factory()->create();
        $product = Product::factory()->create(['name' => 'Laptop Stand X']);
        $product->prices()->create(['price' => 150000, 'source' => 'Shopee', 'checked_at' => now()]);

        foreach (['/og/situs.png', "/og/artikel/{$article->slug}.png", "/og/produk/{$product->slug}.png"] as $url) {
            $res = $this->get($url)->assertOk();
            $this->assertSame('image/png', $res->headers->get('Content-Type'));
            $this->assertStringContainsString('max-age=86400', $res->headers->get('Cache-Control'));
        }
        [$w, $h] = getimagesize(glob(storage_path('app/public/og/artikel-*.png'))[0]);
        $this->assertSame([1200, 630], [$w, $h]);

        $this->get("/og/artikel/{$draft->slug}.png")->assertNotFound();
        $this->get('/og/produk/tidak-ada.png')->assertNotFound();
    }

    public function test_article_has_social_meta_schema_and_share_buttons(): void
    {
        $article = Article::factory()->published()->create(['title' => 'Cara Memilih Laptop Stand']);
        $url = route('article.show', $article->slug);

        $this->get($url)->assertOk()
            ->assertSee('<meta property="og:image" content="'.route('og.article', $article->slug).'">', false)
            ->assertSee('<meta property="og:image:width" content="1200">', false)
            ->assertSee('name="twitter:title"', false)
            ->assertSee('application/rss+xml', false)
            ->assertSee('"inLanguage":"id-ID"', false)
            ->assertSee('https://wa.me/?text=', false)
            ->assertSee(rawurlencode($url.'?utm_source=whatsapp&utm_medium=social&utm_campaign=bagikan'), false)
            ->assertSee('https://www.facebook.com/sharer/sharer.php?u=', false)
            ->assertSee('https://t.me/share/url?url=', false)
            ->assertSee('Salin tautan');
    }

    public function test_product_schema_uses_real_price_only(): void
    {
        $product = Product::factory()->create(['name' => 'Laptop Stand X', 'image_url' => null]);
        $this->get(route('product.show', $product->slug))->assertOk()
            ->assertSee('"@type":"Product"', false)->assertDontSee('"@type":"Offer"', false)
            ->assertDontSee('aggregateRating', false)->assertDontSee('"review"', false);

        $product->prices()->create(['price' => 150000, 'source' => 'Shopee', 'checked_at' => now()]);
        $this->get(route('product.show', $product->slug))
            ->assertSee('"@type":"Offer","price":"150000","priceCurrency":"IDR"', false)
            ->assertSee(route('og.product', $product->slug), false);
    }

    public function test_home_has_site_schema_and_default_share_image(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('"@type":"WebSite"', false)->assertSee('"@type":"Organization"', false)
            ->assertSee('<meta property="og:image" content="'.route('og.site').'">', false);
    }

    public function test_paginated_pages_have_own_canonical(): void
    {
        $this->get('/artikel?page=2')->assertSee('<link rel="canonical" href="'.route('article.index').'?page=2">', false);
        $this->get('/artikel?page=1&utm_source=x')->assertSee('<link rel="canonical" href="'.route('article.index').'">', false);
    }

    public function test_rss_feed_lists_live_articles(): void
    {
        $live = Article::factory()->published()->create(['title' => 'Artikel Tayang & Baru']);
        $draft = Article::factory()->create(['title' => 'Artikel Draf Rahasia']);

        $res = $this->get('/feed.xml')->assertOk();
        $this->assertStringContainsString('application/rss+xml', $res->headers->get('Content-Type'));
        $xml = simplexml_load_string($res->getContent());
        $this->assertNotFalse($xml);
        $this->assertStringContainsString('Artikel Tayang &amp; Baru', $res->getContent());
        $this->assertStringNotContainsString('Artikel Draf Rahasia', $res->getContent());
    }

    public function test_studio_shows_share_card_for_live_article(): void
    {
        $owner = User::factory()->role(UserRole::Owner)->create();
        $article = Article::factory()->published()->create();

        $this->actingAs($owner)->get(route('studio.articles.edit', $article))->assertOk()
            ->assertSee('Bagikan artikel')->assertSee(route('og.article', $article->slug), false)->assertSee('Salin teks + tautan');

        $draft = Article::factory()->create();
        $this->actingAs($owner)->get(route('studio.articles.edit', $draft))->assertOk()->assertDontSee('Bagikan artikel');
    }
}
