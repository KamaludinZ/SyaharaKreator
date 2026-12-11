<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\Studio\Products\Form;
use App\Models\AffiliateLink;
use App\Models\AffiliateProgram;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MultiShopTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_adds_and_edits_shop_info_per_link(): void
    {
        $this->actingAs(User::factory()->role(UserRole::Admin)->create());
        $program = AffiliateProgram::factory()->create();
        $product = Product::factory()->create();

        $c = Livewire::test(Form::class, ['product' => $product])
            ->set('link_program_id', $program->id)
            ->set('link_url', 'https://s.shopee.co.id/toko-a')
            ->set('link_shop_name', 'Toko Alfa Official')
            ->set('link_shop_badge', 'mall')
            ->set('link_price', '150000')
            ->call('addLink')
            ->assertHasNoErrors()
            ->assertSet('link_url', '');

        $link = AffiliateLink::firstOrFail();
        $this->assertSame('Toko Alfa Official', $link->shop_name);
        $this->assertSame('mall', $link->shop_badge->value);
        $this->assertNotNull($link->shop_checked_at);
        $this->assertEquals(150000, $link->price);
        $checkedAt = $link->shop_checked_at;

        $this->travel(2)->days();
        $c->call('editLink', $link->id)
            ->assertSet('link_shop_name', 'Toko Alfa Official')
            ->set('link_shop_name', 'Toko Alfa')
            ->call('addLink')
            ->assertHasNoErrors()
            ->assertSet('editing_link_id', null);

        $link->refresh();
        $this->assertSame('Toko Alfa', $link->shop_name);
        $this->assertSame(1, AffiliateLink::count(), 'Edit tidak membuat link baru.');
        $this->assertTrue($checkedAt->equalTo($link->shop_checked_at), 'Tanggal cek label tidak berubah bila label sama.');

        $c->set('link_shop_badge', 'invalid')->call('addLink')->assertHasErrors('link_shop_badge');
    }

    public function test_product_page_lists_shops_with_badge_price_and_check_date(): void
    {
        $program = AffiliateProgram::factory()->create();
        $product = Product::factory()->create();
        $product->prices()->create(['price' => 160000, 'currency' => 'IDR', 'source' => 'Shopee', 'checked_at' => now()]);
        AffiliateLink::factory()->create(['product_id' => $product->id, 'program_id' => $program->id, 'shop_name' => 'Toko Mahal', 'price' => 175000, 'price_checked_at' => now()]);
        AffiliateLink::factory()->create(['product_id' => $product->id, 'program_id' => $program->id, 'shop_name' => 'Toko Resmi', 'shop_badge' => 'mall', 'shop_checked_at' => now(), 'price' => 160000, 'price_checked_at' => now()]);
        AffiliateLink::factory()->create(['product_id' => $product->id, 'program_id' => $program->id, 'shop_name' => 'Toko Mati', 'status' => 'inactive']);

        $this->get('/produk/'.$product->slug)->assertOk()
            ->assertSee('Pilihan toko')
            ->assertSeeInOrder(['Toko Resmi', 'Shopee Mall', 'Harga tercatat terendah', 'Rp160.000', 'Toko Mahal', 'Rp175.000'])
            ->assertDontSee('Toko Mati')
            ->assertSee('"@type":"AggregateOffer"', false)
            ->assertSee('rel="sponsored nofollow noopener"', false)
            ->assertSee('Pengungkapan');
    }

    public function test_single_plain_link_keeps_simple_button(): void
    {
        $product = Product::factory()->create();
        AffiliateLink::factory()->create(['product_id' => $product->id]);

        $this->get('/produk/'.$product->slug)->assertOk()->assertDontSee('Pilihan toko')->assertSee('Lihat di');
    }
}
