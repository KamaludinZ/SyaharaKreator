<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\Studio\AffiliatePrograms;
use App\Livewire\Studio\Brands;
use App\Livewire\Studio\Categories;
use App\Livewire\Studio\Products\Form;
use App\Livewire\Studio\Products\Index;
use App\Models\AffiliateLink;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

/** Tes regresi untuk temuan code review PR #1. */
class ReviewFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_brand_in_use_shows_error_immediately(): void
    {
        $this->actingAs(User::factory()->create());
        $brand = Brand::factory()->create();
        Product::factory()->create(['brand_id' => $brand->id]);

        Livewire::test(Brands::class)->call('delete', $brand->id)
            ->assertSee('Brand masih dipakai oleh 1 produk');
    }

    public function test_save_message_shows_immediately(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(Categories::class)->set('name', 'Dapur')->call('save')->assertSee('Kategori "Dapur" disimpan.');
    }

    public function test_removing_a_domain_disables_its_links_and_hides_the_button(): void
    {
        $this->actingAs(User::factory()->create());
        $link = AffiliateLink::factory()->create(['affiliate_url' => 'https://shope.ee/x']);

        Livewire::test(AffiliatePrograms::class)
            ->call('edit', $link->program_id)
            ->set('allowed_hosts', "shopee.co.id\n*.shopee.co.id")
            ->call('save')
            ->assertSee('1 link dinonaktifkan');

        $this->assertSame('inactive', $link->fresh()->status->value);
        auth()->logout();
        $this->get('/produk/'.$link->product->slug)->assertDontSee('/go/'.$link->id);
    }

    public function test_link_rejected_by_guard_is_not_shown_even_if_active(): void
    {
        $link = AffiliateLink::factory()->create(['affiliate_url' => 'https://evil.example.com/x']);

        $this->get('/produk/'.$link->product->slug)->assertOk()->assertDontSee('/go/'.$link->id);
    }

    public function test_product_page_does_not_link_inactive_category(): void
    {
        $category = Category::factory()->create(['status' => 'inactive', 'slug' => 'kategori-mati']);
        $product = Product::factory()->create(['category_id' => $category->id]);

        $this->get('/produk/'.$product->slug)->assertOk()->assertDontSee('/kategori/kategori-mati');
        $this->get('/')->assertOk()->assertDontSee($category->name);
    }

    public function test_price_checked_today_in_jakarta_is_accepted_early_morning(): void
    {
        $this->actingAs(User::factory()->create());
        // 06:30 WIB tanggal 11 = 23:30 UTC tanggal 10.
        Carbon::setTestNow(Carbon::parse('2026-12-10 23:30:00', 'UTC'));
        $product = Product::factory()->create();

        Livewire::test(Form::class, ['product' => $product])
            ->assertSet('price_checked_at', '2026-12-11')
            ->set('price', '99000')->set('price_source', 'Shopee')
            ->call('addPrice')
            ->assertHasNoErrors();

        $checked = $product->latestPrice()->first()->checked_at;
        $this->assertSame('2026-12-11', $checked->timezone('Asia/Jakarta')->toDateString());
        Carbon::setTestNow();
    }

    public function test_product_search_is_case_insensitive(): void
    {
        $this->actingAs(User::factory()->create());
        Product::factory()->create(['name' => 'Laptop Stand X']);
        Product::factory()->create(['name' => 'Kipas Angin']);

        Livewire::test(Index::class)->set('search', 'laptop')
            ->assertSee('Laptop Stand X')->assertDontSee('Kipas Angin');
    }

    public function test_email_is_case_insensitive_for_login(): void
    {
        User::factory()->create(['email' => 'Owner@Syahara.ID', 'password' => 'rahasia-panjang-123']);

        $this->assertDatabaseHas('users', ['email' => 'owner@syahara.id']);
        $this->withCaptcha()->post('/login', ['captcha' => 'TES23', 'email' => 'OWNER@syahara.id', 'password' => 'rahasia-panjang-123'])
            ->assertRedirect(route('studio.dashboard'));
    }

    public function test_create_user_command_lowercases_email(): void
    {
        $this->artisan('syahara:buat-user')
            ->expectsQuestion('Nama', 'Pemilik')
            ->expectsQuestion('Email', 'Pemilik@Contoh.com')
            ->expectsQuestion('Password (minimal 12 karakter)', 'rahasia-panjang-123')
            ->assertSuccessful();

        $this->assertDatabaseHas('users', ['email' => 'pemilik@contoh.com', 'role' => 'owner']);
    }

    public function test_category_loop_is_rejected(): void
    {
        $this->actingAs(User::factory()->create());
        $a = Category::factory()->create();
        $b = Category::factory()->create(['parent_id' => $a->id]);

        Livewire::test(Categories::class)->call('edit', $a->id)->set('parent_id', $b->id)->call('save')
            ->assertHasErrors('parent_id');
        $this->assertNull($a->fresh()->parent_id);
    }

    public function test_parent_with_children_cannot_become_child(): void
    {
        $this->actingAs(User::factory()->create());
        $a = Category::factory()->create();
        Category::factory()->create(['parent_id' => $a->id]);
        $c = Category::factory()->create();

        Livewire::test(Categories::class)->call('edit', $a->id)->set('parent_id', $c->id)->call('save')
            ->assertHasErrors('parent_id');
    }

    public function test_deactivated_user_is_stopped_on_next_livewire_action(): void
    {
        $user = User::factory()->role(UserRole::Admin)->create();
        $component = Livewire::actingAs($user)->test(Categories::class)->set('name', 'Baru');

        $user->update(['status' => 'inactive']);
        auth()->setUser($user->fresh());

        $component->call('save')->assertForbidden();
        $this->assertDatabaseMissing('categories', ['name' => 'Baru']);
    }

    public function test_product_card_shows_price_source(): void
    {
        $product = Product::factory()->create();
        $product->prices()->create(['price' => 50000, 'source' => 'Toko Resmi Z', 'checked_at' => now()]);

        $this->get('/')->assertSee('Toko Resmi Z');
    }

    public function test_editor_cannot_call_catalog_actions(): void
    {
        Livewire::actingAs(User::factory()->role(UserRole::Editor)->create())
            ->test(Categories::class)->assertForbidden();
    }
}
