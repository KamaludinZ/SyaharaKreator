<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\Studio\AiCreator;
use App\Livewire\Studio\Research;
use App\Models\AffiliateLink;
use App\Models\AiGeneration;
use App\Models\Article;
use App\Models\Product;
use App\Models\ResearchProject;
use App\Models\User;
use App\Modules\AI\AiProvider;
use App\Modules\AI\AiProviderFactory;
use App\Modules\AI\AiRequest;
use App\Modules\AI\AiResponse;
use App\Modules\AI\AiStudio;
use App\Modules\AI\AiTask;
use App\Modules\Content\ContentFreshness;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class Sprint7Test extends TestCase
{
    use RefreshDatabase;

    public ?AiRequest $lastRequest = null;

    private function fakeAi(string $text = 'hasil AI'): void
    {
        config(['ai.providers.anthropic.api_key' => 'k']);
        $test = $this;
        $provider = new class($text, $test) implements AiProvider
        {
            public function __construct(private string $text, private $test) {}

            public function model(): string
            {
                return 'fake';
            }

            public function generate(AiRequest $request): AiResponse
            {
                $this->test->lastRequest = $request;

                return new AiResponse($this->text, 10, 10, 'end_turn');
            }
        };
        $this->app->instance(AiProviderFactory::class, new class($provider) extends AiProviderFactory
        {
            public function __construct(private AiProvider $p) {}

            public function make(string $key): AiProvider
            {
                return $this->p;
            }
        });
    }

    private function productWithPrice(string $name, array $attrs = []): Product
    {
        $p = Product::factory()->create(['name' => $name, 'slug' => Str::slug($name)]);
        $p->prices()->create(['price' => 500000, 'currency' => 'IDR', 'source' => 'Shopee', 'checked_at' => now()->subDays(2)]);
        foreach ($attrs as $k => $v) {
            $p->attributes()->create(['attribute_name' => $k, 'attribute_value' => $v]);
        }

        return $p;
    }

    public function test_compare_page_shows_only_recorded_data(): void
    {
        $a = $this->productWithPrice('Keyboard Alfa', ['Switch' => 'Red', 'Koneksi' => 'USB']);
        $b = $this->productWithPrice('Keyboard Beta', ['Switch' => 'Brown']);
        $draft = Product::factory()->draft()->create(['name' => 'Rahasia Draf', 'slug' => 'rahasia-draf']);
        AffiliateLink::factory()->create(['product_id' => $a->id]);
        $this->app['env'] = 'production'; // di production, halaman ini tetap noindex

        $this->get('/bandingkan?p[]='.$a->slug.'&p[]='.$b->slug.'&p[]=rahasia-draf')
            ->assertOk()
            ->assertSee('Keyboard Alfa')->assertSee('Keyboard Beta')->assertDontSee('Rahasia Draf')
            ->assertSee('Red')->assertSee('Brown')->assertSee('Koneksi')
            ->assertSee('Shopee')
            ->assertSee('noindex, follow', false)
            ->assertSee('Pengungkapan');

        $this->get('/bandingkan?p[]='.$a->slug)->assertOk()->assertSee('Pilih minimal 2 produk');
        $this->get('/bandingkan?p=bukan-array')->assertOk();
    }

    public function test_category_page_has_compare_form(): void
    {
        $p = $this->productWithPrice('Mouse Gamma');
        $this->get('/kategori/'.$p->category->slug)->assertOk()->assertSee('name="p[]"', false);
    }

    public function test_comparison_task_uses_catalog_data(): void
    {
        $this->fakeAi('| Produk | Switch |');
        $a = $this->productWithPrice('Keyboard Alfa', ['Switch' => 'Red']);
        $b = $this->productWithPrice('Keyboard Beta', ['Switch' => 'Brown']);
        $this->actingAs(User::factory()->role(UserRole::Editor)->create());

        Livewire::test(AiCreator::class)
            ->set('task', 'comparison')
            ->set('form.product_ids', [$a->id])
            ->call('generate')
            ->assertHasErrors('form.product_ids')
            ->set('form.product_ids', [$a->id, $b->id])
            ->call('generate')
            ->assertHasNoErrors();

        $this->assertStringContainsString('Switch: Red', $this->lastRequest->prompt);
        $this->assertStringContainsString('Switch: Brown', $this->lastRequest->prompt);
        $this->assertStringContainsString('Shopee', $this->lastRequest->prompt);
    }

    public function test_social_and_refresh_tasks(): void
    {
        $this->fakeAi();
        $article = Article::factory()->published()->create(['title' => 'Panduan Keyboard', 'body' => str_repeat('isi ', 30)]);
        $this->actingAs(User::factory()->create());

        Livewire::test(AiCreator::class)
            ->set('task', 'social')
            ->call('generate')
            ->assertHasErrors(['form.channel', 'form.article_id'])
            ->set('form.channel', 'instagram')
            ->set('form.article_id', $article->id)
            ->call('generate')
            ->assertHasNoErrors();
        $this->assertStringContainsString('Instagram', $this->lastRequest->prompt);
        $this->assertStringContainsString(route('article.show', $article->slug), $this->lastRequest->prompt);

        Livewire::test(AiCreator::class)
            ->set('task', 'refresh')
            ->set('form.article_id', $article->id)
            ->set('form.performance', 'klik turun 40%')
            ->call('generate')
            ->assertHasNoErrors();
        $this->assertStringContainsString('Tanggal terbit', $this->lastRequest->prompt);
        $this->assertStringContainsString('klik turun 40%', $this->lastRequest->prompt);
        $this->assertSame(2, AiGeneration::count());
    }

    public function test_research_project_keywords_require_source_for_metrics(): void
    {
        $this->actingAs(User::factory()->role(UserRole::Editor)->create());

        $c = Livewire::test(Research::class)
            ->set('name', 'Keyboard kerja')
            ->call('createProject')
            ->assertHasNoErrors();
        $project = ResearchProject::sole();
        $c->assertSet('projectId', $project->id);

        $c->set('keyword', '  Keyboard   Mekanik ')
            ->set('search_volume', '1200')
            ->call('addKeyword')
            ->assertHasErrors(['source', 'measured_at'])
            ->set('source', 'Google Search Console')
            ->set('measured_at', now()->toDateString())
            ->call('addKeyword')
            ->assertHasNoErrors();

        $kw = $project->keywords()->sole();
        $this->assertSame('keyboard mekanik', $kw->keyword);
        $this->assertSame(1200, $kw->search_volume);

        // Tanpa metrik boleh tanpa sumber; duplikat ditolak.
        $c->set('keyword', 'keyboard wireless')->call('addKeyword')->assertHasNoErrors();
        $c->set('keyword', 'keyboard wireless')->call('addKeyword')->assertHasErrors('keyword');

        $c->set('noteTitle', 'Kompetitor')->set('noteBody', 'Situs X kuat di review.')->call('addNote')->assertHasNoErrors();
        $this->assertSame(1, $project->results()->count());

        $c->call('toggleProject');
        $this->assertSame('inactive', $project->fresh()->status->value);
    }

    public function test_ai_result_can_be_saved_to_research_once(): void
    {
        $this->fakeAi('## Ide keyword hebat');
        $this->actingAs(User::factory()->create());
        $project = ResearchProject::create(['name' => 'Proyek A', 'status' => 'active']);

        $c = Livewire::test(AiCreator::class)
            ->set('form.topic', 'keyboard')
            ->call('generate')
            ->set('researchProject', $project->id)
            ->call('saveToResearch')
            ->assertSee('Hasil disimpan');
        $c->call('saveToResearch')->assertSee('sudah tersimpan');

        $result = $project->results()->sole();
        $this->assertSame('keyword', $result->result_type);
        $this->assertStringContainsString('Ide keyword hebat', $result->data);
    }

    public function test_editor_cannot_save_other_users_generation(): void
    {
        $this->fakeAi('rahasia');
        $other = User::factory()->role(UserRole::Editor)->create();
        $g = app(AiStudio::class)->start($other, AiTask::Keyword, 'anthropic', ['topic' => 'x']);
        $project = ResearchProject::create(['name' => 'P', 'status' => 'active']);

        $this->actingAs(User::factory()->role(UserRole::Editor)->create());
        Livewire::test(AiCreator::class)
            ->set('selected', $g->id)
            ->set('researchProject', $project->id)
            ->call('saveToResearch')
            ->assertNotFound();
        $this->assertSame(0, $project->results()->count());
    }

    public function test_stale_content_reminders(): void
    {
        $old = Article::factory()->published()->create(['title' => 'Artikel Lama']);
        Article::whereKey($old->id)->update(['updated_at' => now()->subDays(200)]);

        $withStalePrice = Article::factory()->published()->create(['title' => 'Harga Usang']);
        $p = Product::factory()->create();
        $p->prices()->create(['price' => 1000, 'currency' => 'IDR', 'source' => 'Toko', 'checked_at' => now()->subDays(60)]);
        $withStalePrice->products()->attach($p->id);

        Article::factory()->published()->create(['title' => 'Artikel Segar']);

        $titles = app(ContentFreshness::class)->staleArticles()->pluck('article.title');
        $this->assertEqualsCanonicalizing(['Artikel Lama', 'Harga Usang'], $titles->all());

        $this->actingAs(User::factory()->create());
        $this->get('/studio')->assertSee('Konten perlu diperbarui')->assertSee('Harga Usang')->assertDontSee('Artikel Segar');
    }

    public function test_research_page_access(): void
    {
        $this->get('/studio/riset')->assertRedirect('/login');
        $this->actingAs(User::factory()->role(UserRole::Editor)->create())->get('/studio/riset')->assertOk()->assertSee('Research Center');
    }
}
