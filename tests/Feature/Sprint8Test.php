<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\Studio\AiCreator;
use App\Livewire\Studio\Analytics;
use App\Livewire\Studio\Articles\Form as ArticleForm;
use App\Livewire\Studio\ContentCalendar;
use App\Livewire\Studio\Opportunities;
use App\Livewire\Studio\Research;
use App\Models\AffiliateClick;
use App\Models\AffiliateConversion;
use App\Models\AffiliateLink;
use App\Models\Article;
use App\Models\Product;
use App\Models\ResearchProject;
use App\Models\User;
use App\Modules\AI\AiProvider;
use App\Modules\AI\AiProviderFactory;
use App\Modules\AI\AiRequest;
use App\Modules\AI\AiResponse;
use App\Modules\Catalog\OpportunityScorer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class Sprint8Test extends TestCase
{
    use RefreshDatabase;

    public ?AiRequest $lastRequest = null;

    public function test_opportunity_score_is_transparent_and_data_based(): void
    {
        // Produk A: banyak klik, belum ada artikel, data lengkap → peluang tinggi.
        $a = Product::factory()->create(['name' => 'Produk Alfa', 'image_url' => 'https://cdn.example.test/a.jpg']);
        $linkA = AffiliateLink::factory()->create(['product_id' => $a->id]);
        $a->prices()->create(['price' => 1000, 'currency' => 'IDR', 'source' => 'Toko', 'checked_at' => now()->subDay()]);
        foreach (['A' => 1, 'B' => 2, 'C' => 3] as $k => $v) {
            $a->attributes()->create(['attribute_name' => $k, 'attribute_value' => (string) $v]);
        }
        $a->sources()->create(['source_url' => 'https://example.test', 'source_type' => 'official', 'checked_at' => now()]);
        foreach (range(1, 10) as $i) {
            AffiliateClick::create(['affiliate_link_id' => $linkA->id, 'clicked_at' => now()->subHours($i)]);
        }

        // Produk B: tanpa klik, tanpa link, data minim.
        $b = Product::factory()->create(['name' => 'Produk Beta', 'summary' => null]);
        // Produk draf tidak ikut.
        Product::factory()->draft()->create(['name' => 'Produk Draf']);

        $rows = app(OpportunityScorer::class)->score();
        $this->assertSame(['Produk Alfa', 'Produk Beta'], $rows->pluck('name')->all());

        $alfa = $rows->firstWhere('name', 'Produk Alfa');
        $this->assertSame(40, $alfa['demand']);
        $this->assertSame(20, $alfa['gap']);
        $this->assertSame(40, $alfa['readiness']);
        $this->assertSame(100, $alfa['score']);
        $this->assertSame('Tulis artikel untuk produk ini', $alfa['actions'][0]);

        $beta = $rows->firstWhere('name', 'Produk Beta');
        $this->assertSame(0, $beta['demand']);
        $this->assertSame(0, $beta['gap']);
        $this->assertContains('Tambah/aktifkan link affiliate', $beta['actions']);

        // Setelah ada artikel terbit, celah konten mengecil.
        $art = Article::factory()->published()->create();
        $art->products()->attach($a->id);
        $this->assertSame(10, app(OpportunityScorer::class)->score()->firstWhere('name', 'Produk Alfa')['gap']);

        $this->actingAs(User::factory()->create());
        Livewire::test(Opportunities::class)->assertSee('Produk Alfa')->assertDontSee('Produk Draf');
    }

    public function test_opportunities_page_is_for_owner_admin_only(): void
    {
        $this->actingAs(User::factory()->role(UserRole::Editor)->create());
        $this->get('/studio/peluang')->assertForbidden();
        Livewire::test(Opportunities::class)->assertForbidden();
    }

    public function test_content_calendar_shows_plans_schedule_and_overdue(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 15)->setTime(5, 0));
        $editor = User::factory()->role(UserRole::Editor)->create(['name' => 'Penulis Satu']);
        $this->actingAs($editor);

        Article::factory()->create(['title' => 'Rencana Desember', 'planned_at' => '2026-12-20', 'assigned_to' => $editor->id]);
        Article::factory()->create(['title' => 'Terlambat', 'planned_at' => '2026-12-01']);
        Article::factory()->create(['title' => 'Milik Orang Lain', 'planned_at' => '2026-12-22']);
        Article::factory()->create(['title' => 'Terjadwal', 'status' => 'published', 'published_at' => now()->addDays(3)]);
        Article::factory()->create(['title' => 'Januari', 'planned_at' => '2027-01-05']);

        Livewire::test(ContentCalendar::class)
            ->assertSee('Rencana Desember')->assertSee('Penulis Satu')
            ->assertSee('Terjadwal')->assertSee('Lewat rencana')->assertSee('Terlambat')
            ->assertDontSee('Januari')
            ->set('mine', true)
            ->assertSee('Rencana Desember')->assertDontSee('Milik Orang Lain')
            ->call('shift', 1)
            ->assertSet('month', '2027-01')
            ->set('mine', false)
            ->assertSee('Januari');

        Livewire::withQueryParams(['bulan' => 'bukan-bulan'])->test(ContentCalendar::class)->assertOk();
    }

    public function test_article_form_saves_plan_and_assignee(): void
    {
        $owner = User::factory()->create();
        $editor = User::factory()->role(UserRole::Editor)->create();
        $inactive = User::factory()->inactive()->create();
        $this->actingAs($owner);

        Livewire::test(ArticleForm::class)
            ->set('title', 'Artikel Berencana')
            ->set('slug', 'artikel-berencana')
            ->set('planned_at', '2026-12-31')
            ->set('assigned_to', $inactive->id)
            ->call('save')
            ->assertHasErrors('assigned_to')
            ->set('assigned_to', $editor->id)
            ->call('save')
            ->assertHasNoErrors();

        $article = Article::where('slug', 'artikel-berencana')->sole();
        $this->assertSame('2026-12-31', $article->planned_at->toDateString());
        $this->assertSame($editor->id, $article->assigned_to);
    }

    public function test_competitors_and_competitor_ai_task(): void
    {
        $this->actingAs(User::factory()->role(UserRole::Editor)->create());
        $project = ResearchProject::create(['name' => 'Proyek', 'status' => 'active']);

        Livewire::test(Research::class, ['projectId' => $project->id])
            ->set('projectId', $project->id)
            ->set('compUrl', 'javascript:alert(1)')
            ->call('addCompetitor')
            ->assertHasErrors(['compName', 'compUrl'])
            ->set('compName', 'Situs Pesaing')
            ->set('compUrl', 'https://pesaing.example.test')
            ->call('addCompetitor')
            ->assertHasNoErrors()
            ->assertSee('Situs Pesaing');
        $this->assertSame(1, $project->competitors()->count());

        config(['ai.providers.anthropic.api_key' => 'k']);
        $test = $this;
        $this->app->instance(AiProviderFactory::class, new class($test) extends AiProviderFactory
        {
            public function __construct(private $test) {}

            public function make(string $key): AiProvider
            {
                $t = $this->test;

                return new class($t) implements AiProvider
                {
                    public function __construct(private $t) {}

                    public function model(): string
                    {
                        return 'x';
                    }

                    public function generate(AiRequest $r): AiResponse
                    {
                        $this->t->lastRequest = $r;

                        return new AiResponse('analisis', 1, 1);
                    }
                };
            }
        });

        Livewire::test(AiCreator::class)
            ->set('task', 'competitor')
            ->call('generate')
            ->assertHasErrors(['form.competitor', 'form.competitor_content'])
            ->set('form.competitor', 'Situs Pesaing')
            ->set('form.competitor_content', 'Isi artikel pesaing tentang keyboard.')
            ->call('generate')
            ->assertHasNoErrors();
        $this->assertStringContainsString('Isi artikel pesaing', $this->lastRequest->prompt);
        $this->assertStringContainsString('JANGAN menyarankan menyalin', $this->lastRequest->system);
    }

    public function test_analytics_compares_programs(): void
    {
        $link = AffiliateLink::factory()->create();
        AffiliateClick::create(['affiliate_link_id' => $link->id, 'clicked_at' => now()->subHour()]);
        AffiliateConversion::create(['program_id' => $link->program_id, 'order_reference' => 'A1', 'commission' => 15000, 'status' => 'approved', 'reported_at' => now()->toDateString()]);

        $this->actingAs(User::factory()->create());
        Livewire::test(Analytics::class)
            ->assertSee('Perbandingan program affiliate')
            ->assertSee($link->program->name)
            ->assertSee('Rp15.000');
    }
}
