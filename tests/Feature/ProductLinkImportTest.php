<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\Studio\Products\Form;
use App\Models\AffiliateProgram;
use App\Models\Brand;
use App\Models\Product;
use App\Models\User;
use App\Modules\Import\ProductLinkImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class ProductLinkImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->role(UserRole::Admin)->create());
        AffiliateProgram::factory()->create();
        AffiliateProgram::factory()->create(['name' => 'Toko Contoh', 'allowed_hosts' => ['toko.example.com']]);
        Http::preventStrayRequests();
    }

    private function productPage(): string
    {
        $ld = json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => 'Kipas Angin Meja &amp; Mini',
            'description' => "Kipas kecil untuk meja kerja.\nTiga tingkat kecepatan.",
            'image' => ['https://cdn.example.com/kipas.jpg'],
            'brand' => ['@type' => 'Brand', 'name' => 'Sejuk'],
            'offers' => ['@type' => 'Offer', 'price' => '149000', 'priceCurrency' => 'IDR'],
            'additionalProperty' => [['name' => 'Daya', 'value' => '25 W'], ['name' => 'Garansi', 'value' => '1 tahun']],
        ]);

        return '<html><head><title>Toko</title><meta property="og:title" content="OG Kipas">'
            ."<script type=\"application/ld+json\">{$ld}</script></head><body><script>alert(1)</script></body></html>";
    }

    public function test_page_meta_fills_empty_fields_and_saves_price_link_and_source(): void
    {
        Brand::create(['name' => 'Sejuk', 'slug' => 'sejuk']);
        Http::fake(['https://toko.example.com/*' => Http::response($this->productPage(), 200, ['Content-Type' => 'text/html; charset=utf-8'])]);

        $c = Livewire::test(Form::class)
            ->set('import_url', 'https://toko.example.com/p/kipas')
            ->call('importFromLink')
            ->assertHasNoErrors()
            ->assertSet('name', 'Kipas Angin Meja & Mini')
            ->assertSet('slug', 'kipas-angin-meja-mini')
            ->assertSet('image_url', 'https://cdn.example.com/kipas.jpg')
            ->assertSet('summary', 'Kipas kecil untuk meja kerja.')
            ->assertSet('specs', [['name' => 'Daya', 'value' => '25 W'], ['name' => 'Garansi', 'value' => '1 tahun']])
            ->assertSet('pending_price.price', 149000.0)
            ->assertSet('pending_price.source', 'toko.example.com')
            ->assertSee('Data dari halaman toko');

        $this->assertSame(0, Product::count(), 'Belum ada yang tersimpan sebelum admin menekan Simpan.');

        $c->call('save')->assertHasNoErrors();

        $product = Product::firstOrFail();
        $this->assertSame('draft', $product->status->value, 'Hasil impor tidak pernah langsung terbit.');
        $this->assertSame('Sejuk', $product->brand->name);
        $this->assertEquals(149000, $product->prices()->first()->price);
        $this->assertSame('https://toko.example.com/p/kipas', $product->affiliateLinks()->first()->affiliate_url);
        $this->assertSame('https://toko.example.com/p/kipas', $product->sources()->first()->source_url);
        $this->assertStringNotContainsString('<script', (string) $product->description);
    }

    public function test_existing_values_are_not_overwritten(): void
    {
        Http::fake(['https://toko.example.com/*' => Http::response($this->productPage(), 200, ['Content-Type' => 'text/html'])]);

        Livewire::test(Form::class)
            ->set('name', 'Nama Buatan Saya')
            ->set('import_url', 'https://toko.example.com/p/kipas')
            ->call('importFromLink')
            ->assertSet('name', 'Nama Buatan Saya')
            ->assertSee('Tidak diubah');
    }

    public function test_rejects_unlisted_domains_ip_and_unsafe_redirects(): void
    {
        Http::fake([
            'https://shope.ee/internal' => Http::response('', 302, ['Location' => 'http://169.254.169.254/latest']),
            'https://shope.ee/luar' => Http::response('', 301, ['Location' => 'https://jahat.example.net/x']),
        ]);

        Livewire::test(Form::class)->set('import_url', 'https://jahat.example.net/p')->call('importFromLink')->assertHasErrors('import_url');
        Livewire::test(Form::class)->set('import_url', 'https://127.0.0.1/p')->call('importFromLink')->assertHasErrors('import_url');
        Livewire::test(Form::class)->set('import_url', 'https://shope.ee/internal')->call('importFromLink')->assertHasErrors('import_url');
        Livewire::test(Form::class)->set('import_url', 'https://shope.ee/luar')->call('importFromLink')->assertHasErrors('import_url');

        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), '169.254') || str_contains($r->url(), 'jahat'));
    }

    public function test_shopee_short_link_uses_official_api_when_configured(): void
    {
        config(['syahara.shopee_affiliate.app_id' => '12345', 'syahara.shopee_affiliate.secret' => 'rahasia']);
        Http::fake([
            'https://s.shopee.co.id/abc' => Http::response('', 302, ['Location' => 'https://shopee.co.id/Headset-Gaming-i.111222.333444555?sp_atk=x']),
            'https://open-api.affiliate.shopee.co.id/graphql' => Http::response(['data' => ['productOfferV2' => ['nodes' => [[
                'itemId' => 333444555, 'productName' => 'Headset Gaming RGB', 'imageUrl' => 'https://cf.shopee.co.id/file/abc',
                'priceMin' => '199000', 'priceMax' => '249000', 'shopName' => 'Toko Resmi', 'offerLink' => 'https://s.shopee.co.id/xyz',
            ]]]]]),
        ]);

        Livewire::test(Form::class)
            ->set('import_url', 'https://s.shopee.co.id/abc')
            ->call('importFromLink')
            ->assertHasNoErrors()
            ->assertSet('name', 'Headset Gaming RGB')
            ->assertSet('pending_price.price', 199000.0)
            ->assertSet('pending_price.source', 'Shopee')
            ->assertSet('pending_link.url', 'https://s.shopee.co.id/xyz')
            ->assertSee('Shopee Affiliate API')
            ->assertSee('bervariasi');

        Http::assertSent(function (Request $r) {
            if (! str_contains($r->url(), 'open-api.affiliate.shopee.co.id')) {
                return false;
            }
            preg_match('/^SHA256 Credential=12345, Timestamp=(\d+), Signature=([a-f0-9]{64})$/', $r->header('Authorization')[0], $m);

            return $m && $m[2] === hash('sha256', '12345'.$m[1].$r->body().'rahasia')
                && str_contains($r->body(), 'shopId:111222,itemId:333444555');
        });
        // Halaman produk Shopee tidak diunduh saat API tersedia.
        Http::assertNotSent(fn (Request $r) => str_starts_with($r->url(), 'https://shopee.co.id/'));
    }

    public function test_shopee_without_api_explains_what_to_do(): void
    {
        Http::fake(['https://shopee.co.id/*' => Http::response('<html><head><title>Shopee Indonesia</title></head></html>', 200, ['Content-Type' => 'text/html'])]);

        Livewire::test(Form::class)
            ->set('import_url', 'https://shopee.co.id/product/111222/333444555')
            ->call('importFromLink')
            ->assertHasNoErrors()
            ->assertSet('name', '') // judul umum "Shopee Indonesia" tidak dipakai sebagai nama produk
            ->assertSee('Shopee API belum dipasang')
            ->assertSee('Pasang kredensial Shopee Affiliate Open API');
    }

    public function test_spec_text_parser_supports_common_formats(): void
    {
        $this->assertSame(
            [['name' => 'Merek', 'value' => 'Xiaomi'], ['name' => 'Berat', 'value' => '1,2 kg']],
            ProductLinkImporter::parseSpecText("Merek: Xiaomi\n\nBerat:   1,2 kg\n"),
        );
        $this->assertSame(
            [['name' => 'Merek', 'value' => 'Xiaomi'], ['name' => 'Garansi', 'value' => '1 tahun']],
            ProductLinkImporter::parseSpecText("Merek\nXiaomi\nGaransi\n1 tahun"),
        );
        $this->assertSame([['name' => 'Warna', 'value' => 'Hitam']], ProductLinkImporter::parseSpecText("Warna\tHitam"));

        Livewire::test(Form::class)
            ->set('specs', [['name' => 'Warna', 'value' => 'Putih']])
            ->set('import_specs_text', "Warna: Hitam\nDaya: 10 W")
            ->call('importSpecsFromText')
            ->assertSet('specs', [['name' => 'Warna', 'value' => 'Putih'], ['name' => 'Daya', 'value' => '10 W']]);
    }

    public function test_shopee_ids_are_parsed_from_common_url_shapes(): void
    {
        $this->assertSame(['shop_id' => '111222', 'item_id' => '333444'], ProductLinkImporter::shopeeIds('https://shopee.co.id/Nama-Produk-i.111222.333444?x=1'));
        $this->assertSame(['shop_id' => '111222', 'item_id' => '333444'], ProductLinkImporter::shopeeIds('https://shopee.co.id/product/111222/333444'));
        $this->assertNull(ProductLinkImporter::shopeeIds('https://shopee.com.my/product/111222/333444'));
    }
}
