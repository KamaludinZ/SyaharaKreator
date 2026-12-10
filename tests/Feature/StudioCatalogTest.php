<?php

namespace Tests\Feature;

use App\Livewire\Studio\AffiliatePrograms;
use App\Livewire\Studio\Brands;
use App\Livewire\Studio\Categories;
use App\Livewire\Studio\Products\Form;
use App\Models\AffiliateProgram;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StudioCatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    public function test_category_can_be_created_with_auto_slug(): void
    {
        Livewire::test(Categories::class)
            ->set('name', 'Aksesori Laptop')
            ->assertSet('slug', 'aksesori-laptop')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('categories', ['slug' => 'aksesori-laptop', 'status' => 'active']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'category.created']);
    }

    public function test_category_slug_must_be_unique(): void
    {
        Category::factory()->create(['slug' => 'dapur']);

        Livewire::test(Categories::class)->set('name', 'Dapur')->set('slug', 'dapur')->call('save')
            ->assertHasErrors(['slug' => 'unique']);
    }

    public function test_category_can_be_deactivated(): void
    {
        $category = Category::factory()->create();

        Livewire::test(Categories::class)->call('toggleStatus', $category->id);
        $this->assertSame('inactive', $category->fresh()->status->value);
    }

    public function test_brand_in_use_is_not_deleted(): void
    {
        $brand = Brand::factory()->create();
        Product::factory()->create(['brand_id' => $brand->id]);

        Livewire::test(Brands::class)->call('delete', $brand->id);
        $this->assertModelExists($brand);
    }

    public function test_program_requires_allowed_hosts(): void
    {
        Livewire::test(AffiliatePrograms::class)
            ->set('name', 'Program X')->set('allowed_hosts', '')->call('save')
            ->assertHasErrors('allowed_hosts');

        Livewire::test(AffiliatePrograms::class)
            ->set('name', 'Program X')->set('allowed_hosts', "Contoh.com\n*.contoh.com")->call('save')
            ->assertHasNoErrors();

        $this->assertSame(['contoh.com', '*.contoh.com'], AffiliateProgram::first()->allowed_hosts);
    }

    public function test_product_can_be_created_with_specs(): void
    {
        $category = Category::factory()->create();

        Livewire::test(Form::class)
            ->set('name', 'Keyboard Mekanik K1')
            ->set('category_id', $category->id)
            ->set('status', 'draft')
            ->call('addSpec')
            ->set('specs.0.name', 'Switch')
            ->set('specs.0.value', 'Brown')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect();

        $product = Product::firstWhere('slug', 'keyboard-mekanik-k1');
        $this->assertNotNull($product);
        $this->assertSame('Brown', $product->attributes()->first()->attribute_value);
    }

    public function test_price_needs_source_and_date(): void
    {
        $product = Product::factory()->create();

        Livewire::test(Form::class, ['product' => $product])
            ->set('price', '150000')->set('price_source', '')->call('addPrice')
            ->assertHasErrors('price_source');

        Livewire::test(Form::class, ['product' => $product])
            ->set('price', '150000')->set('price_source', 'Shopee')->call('addPrice')
            ->assertHasNoErrors();

        $this->assertSame('150000.00', $product->latestPrice()->first()->price);
    }

    public function test_affiliate_link_must_match_program_domain(): void
    {
        $product = Product::factory()->create();
        $program = AffiliateProgram::factory()->create();

        Livewire::test(Form::class, ['product' => $product])
            ->set('link_program_id', $program->id)
            ->set('link_url', 'https://bukan-shopee.com/x')
            ->call('addLink')
            ->assertHasErrors('link_url');

        Livewire::test(Form::class, ['product' => $product])
            ->set('link_program_id', $program->id)
            ->set('link_url', 'https://s.shopee.co.id/abc')
            ->call('addLink')
            ->assertHasNoErrors();

        $this->assertSame(1, $product->affiliateLinks()->count());
    }
}
