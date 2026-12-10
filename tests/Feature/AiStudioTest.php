<?php

namespace Tests\Feature;

use App\Enums\ArticleStatus;
use App\Enums\GenerationStatus;
use App\Enums\UserRole;
use App\Livewire\Studio\AiCreator;
use App\Models\AiGeneration;
use App\Models\AiPrompt;
use App\Models\AiUsageLog;
use App\Models\Article;
use App\Models\User;
use App\Modules\AI\AiBudget;
use App\Modules\AI\AiProvider;
use App\Modules\AI\AiProviderException;
use App\Modules\AI\AiProviderFactory;
use App\Modules\AI\AiRequest;
use App\Modules\AI\AiResponse;
use App\Modules\AI\AiStudio;
use App\Modules\AI\AiTask;
use App\Modules\AI\Providers\AnthropicProvider;
use App\Modules\AI\Providers\OpenAiProvider;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class AiStudioTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<int, AiRequest> */
    public array $requests = [];

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'ai.providers.anthropic.api_key' => 'test-key',
            'ai.providers.openai.api_key' => 'test-key',
            'ai.monthly_budget_idr' => 200000,
            'ai.usd_to_idr' => 16000,
        ]);
    }

    /** Ganti provider sungguhan dengan palsu yang mengembalikan $result. */
    private function fakeAi(AiResponse|\Throwable $result): void
    {
        $test = $this;
        $provider = new class($result, $test) implements AiProvider
        {
            public function __construct(private AiResponse|\Throwable $result, private $test) {}

            public function model(): string
            {
                return 'fake-model';
            }

            public function generate(AiRequest $request): AiResponse
            {
                $this->test->requests[] = $request;
                if ($this->result instanceof \Throwable) {
                    throw $this->result;
                }

                return $this->result;
            }
        };

        $this->app->instance(AiProviderFactory::class, new class($provider) extends AiProviderFactory
        {
            public function __construct(private AiProvider $provider) {}

            public function make(string $key): AiProvider
            {
                return $this->provider;
            }
        });
    }

    public function test_keyword_task_runs_and_logs_usage_and_cost(): void
    {
        $this->fakeAi(new AiResponse("## Ide keyword\n- keyboard kerja", 1000, 2000, 'end_turn'));
        $this->actingAs($user = User::factory()->create());

        Livewire::test(AiCreator::class)
            ->set('task', 'keyword')
            ->set('provider', 'anthropic')
            ->set('form.topic', 'keyboard untuk kerja')
            ->call('generate')
            ->assertHasNoErrors()
            ->assertSee('Ide keyword');

        $g = AiGeneration::sole();
        $this->assertSame(GenerationStatus::Succeeded, $g->status);
        $this->assertSame($user->id, $g->user_id);
        $this->assertSame(['topic' => 'keyboard untuk kerja'], $g->input);
        $this->assertSame(1, $g->prompt->version);
        $this->assertStringContainsString('keyboard untuk kerja', $this->requests[0]->prompt);
        $this->assertStringContainsString('JANGAN mengarang', $this->requests[0]->system);

        // Claude default: $4 / $20 per 1 juta token. 1000*4 + 2000*20 = 44000 / 1e6 = $0.044
        $usage = AiUsageLog::sole();
        $this->assertEquals(0.044, (float) $usage->cost_usd);
        $this->assertEquals(704, (float) $usage->cost_idr);
        $this->assertSame(3000, $usage->input_tokens + $usage->output_tokens);
    }

    public function test_article_writer_only_creates_a_draft(): void
    {
        $this->fakeAi(new AiResponse(str_repeat('Isi draf artikel. ', 20), 500, 1500, 'end_turn'));
        $this->actingAs($user = User::factory()->role(UserRole::Editor)->create());

        Livewire::test(AiCreator::class)
            ->set('task', 'article')
            ->set('form.title', 'Keyboard Terbaik untuk Kerja')
            ->set('form.article_type', 'guide')
            ->set('form.brief', 'Bahas keyboard mekanik dan membran.')
            ->set('form.keywords', 'keyboard kerja, keyboard kantor')
            ->call('generate')
            ->assertHasNoErrors()
            ->assertSee('Draf artikel dibuat');

        $article = Article::sole();
        $this->assertSame(ArticleStatus::Draft, $article->status);
        $this->assertNull($article->published_at);
        $this->assertSame($user->id, $article->author_id);
        $this->assertSame('keyboard-terbaik-untuk-kerja', $article->slug);
        $this->assertSame('keyboard kerja', $article->seo->focus_keyword);
        $this->assertSame(1, $article->versions()->count());
        $this->assertSame($article->id, AiGeneration::sole()->article_id);
    }

    public function test_article_writer_makes_unique_slug(): void
    {
        Article::factory()->create(['slug' => 'judul-sama']);
        $this->fakeAi(new AiResponse('Isi', 10, 10, 'end_turn'));
        $this->actingAs(User::factory()->create());

        app(AiStudio::class)->start(auth()->user(), AiTask::Article, 'anthropic', [
            'title' => 'Judul Sama', 'article_type' => 'guide', 'brief' => 'x',
        ]);

        $this->assertSame(2, Article::count());
        $this->assertStringStartsWith('judul-sama-', Article::latest('id')->first()->slug);
    }

    public function test_provider_failure_marks_failed_and_keeps_existing_drafts(): void
    {
        $existing = Article::factory()->create(['status' => ArticleStatus::Draft, 'body' => 'draf lama']);
        $this->fakeAi(new AiProviderException('Gagal menghubungi Claude: timeout'));
        $this->actingAs(User::factory()->create());

        Livewire::test(AiCreator::class)
            ->set('task', 'article')
            ->set('form.title', 'Judul Baru')
            ->set('form.brief', 'Brief')
            ->call('generate')
            ->assertSee('timeout');

        $g = AiGeneration::sole();
        $this->assertSame(GenerationStatus::Failed, $g->status);
        $this->assertSame('failed', $g->jobs()->sole()->job_status);
        $this->assertSame(1, Article::count());
        $this->assertSame('draf lama', $existing->fresh()->body);
        $this->assertSame(0, AiUsageLog::count());
    }

    public function test_refusal_is_recorded_without_creating_article(): void
    {
        $this->fakeAi(new AiResponse('', 100, 5, 'refusal', refused: true));
        $this->actingAs(User::factory()->create());

        app(AiStudio::class)->start(auth()->user(), AiTask::Article, 'anthropic', [
            'title' => 'X', 'article_type' => 'guide', 'brief' => 'y',
        ]);

        $this->assertSame(GenerationStatus::Refused, AiGeneration::sole()->status);
        $this->assertSame(0, Article::count());
        $this->assertSame(1, AiUsageLog::count());
    }

    public function test_truncated_article_gets_warning(): void
    {
        $this->fakeAi(new AiResponse('Isi yang terpotong', 100, 8000, 'max_tokens', truncated: true));
        $this->actingAs(User::factory()->create());

        app(AiStudio::class)->start(auth()->user(), AiTask::Article, 'openai', [
            'title' => 'Panjang', 'article_type' => 'guide', 'brief' => 'y',
        ]);

        $this->assertStringContainsString('terpotong', Article::sole()->body);
        $this->assertStringContainsString('terpotong', AiGeneration::sole()->error_message);
    }

    public function test_budget_blocks_new_requests(): void
    {
        $this->fakeAi(new AiResponse('ok', 1, 1));
        config(['ai.monthly_budget_idr' => 100]);
        $this->actingAs(User::factory()->create());

        Livewire::test(AiCreator::class)
            ->set('form.topic', 'apa saja')
            ->call('generate')
            ->assertHasErrors('provider');

        $this->assertSame(0, AiGeneration::count());
        $this->assertCount(0, $this->requests);
    }

    public function test_spent_budget_counts_this_month_only(): void
    {
        $this->fakeAi(new AiResponse('ok', 1000, 2000));
        $this->actingAs(User::factory()->create());
        $studio = app(AiStudio::class);
        $studio->start(auth()->user(), AiTask::Keyword, 'anthropic', ['topic' => 'a']);

        AiUsageLog::query()->update(['created_at' => now()->subMonths(2)]);
        $budget = app(AiBudget::class);
        $this->assertEquals(0, $budget->spentThisMonthIdr());
    }

    public function test_provider_without_api_key_is_rejected(): void
    {
        $this->fakeAi(new AiResponse('ok', 1, 1));
        config(['ai.providers.openai.api_key' => null]);
        $this->actingAs(User::factory()->create());

        Livewire::test(AiCreator::class)
            ->set('provider', 'openai')
            ->set('form.topic', 'x')
            ->call('generate')
            ->assertHasErrors('provider');

        Livewire::test(AiCreator::class)
            ->set('provider', 'tidak-ada')
            ->set('form.topic', 'x')
            ->call('generate')
            ->assertHasErrors('provider');

        $this->assertSame(0, AiGeneration::count());
    }

    public function test_hourly_limit_per_user(): void
    {
        $this->fakeAi(new AiResponse('ok', 1, 1));
        config(['ai.per_user_hourly_limit' => 2]);
        $this->actingAs($user = User::factory()->create());
        $studio = app(AiStudio::class);

        $studio->start($user, AiTask::Keyword, 'anthropic', ['topic' => 'a']);
        $studio->start($user, AiTask::Keyword, 'anthropic', ['topic' => 'b']);

        $this->expectException(ValidationException::class);
        $studio->start($user, AiTask::Keyword, 'anthropic', ['topic' => 'c']);
    }

    public function test_editor_sees_only_own_generations_admin_sees_all(): void
    {
        $this->fakeAi(new AiResponse('hasil milik orang lain', 1, 1));
        $other = User::factory()->role(UserRole::Editor)->create(['name' => 'Penulis Lain']);
        $g = app(AiStudio::class)->start($other, AiTask::Keyword, 'anthropic', ['topic' => 'rahasia']);

        $this->actingAs(User::factory()->role(UserRole::Editor)->create());
        Livewire::test(AiCreator::class)
            ->assertDontSee('Penulis Lain')
            ->call('show', $g->id)
            ->assertDontSee('hasil milik orang lain');

        $this->actingAs(User::factory()->role(UserRole::Admin)->create());
        Livewire::test(AiCreator::class)
            ->assertSee('Penulis Lain')
            ->call('show', $g->id)
            ->assertSee('hasil milik orang lain');
    }

    public function test_seo_audit_reads_article_without_changing_it(): void
    {
        $article = Article::factory()->create(['title' => 'Artikel Diaudit', 'body' => 'isi asli artikel']);
        $this->fakeAi(new AiResponse('✅ Judul bagus', 1, 1));
        $this->actingAs(User::factory()->create());

        Livewire::test(AiCreator::class)
            ->set('task', 'seo_audit')
            ->set('form.article_id', $article->id)
            ->call('generate')
            ->assertHasNoErrors();

        $this->assertStringContainsString('isi asli artikel', $this->requests[0]->prompt);
        $this->assertSame('isi asli artikel', $article->fresh()->body);
        $this->assertSame(1, Article::count());
    }

    public function test_output_html_is_sanitized(): void
    {
        $this->fakeAi(new AiResponse("<script>alert(1)</script>\n[klik](javascript:alert(1))", 1, 1));
        $this->actingAs(User::factory()->create());
        $g = app(AiStudio::class)->start(auth()->user(), AiTask::Keyword, 'anthropic', ['topic' => 'a']);

        $html = $g->fresh()->outputHtml();
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('javascript:', $html);
    }

    public function test_prompt_version_increments_when_template_changes(): void
    {
        $this->fakeAi(new AiResponse('ok', 1, 1));
        $this->actingAs($user = User::factory()->create());
        AiPrompt::create(['name' => 'keyword', 'version' => 1, 'template' => 'teks lama']);

        $g = app(AiStudio::class)->start($user, AiTask::Keyword, 'anthropic', ['topic' => 'a']);
        $this->assertSame(2, $g->prompt->version);

        $g2 = app(AiStudio::class)->start($user, AiTask::Keyword, 'anthropic', ['topic' => 'b']);
        $this->assertSame($g->prompt_id, $g2->prompt_id);
    }

    public function test_page_requires_login_and_active_user(): void
    {
        $this->get('/studio/ai')->assertRedirect('/login');
        $this->actingAs(User::factory()->inactive()->create())->get('/studio/ai')->assertRedirect('/login');
        $this->actingAs(User::factory()->role(UserRole::Editor)->create())->get('/studio/ai')->assertOk()->assertSee('AI Creator Studio');
    }

    public function test_openai_provider_parses_responses_api(): void
    {
        Http::fake(['api.openai.com/*' => Http::response([
            'status' => 'completed',
            'output' => [
                ['type' => 'reasoning', 'summary' => []],
                ['type' => 'message', 'content' => [['type' => 'output_text', 'text' => 'Halo dari OpenAI']]],
            ],
            'usage' => ['input_tokens' => 12, 'output_tokens' => 34],
        ])]);

        $provider = new OpenAiProvider(config('ai.providers.openai'));
        $res = $provider->generate(new AiRequest('sistem', 'pesan', 100));

        $this->assertSame('Halo dari OpenAI', $res->text);
        $this->assertSame(12, $res->inputTokens);
        $this->assertSame(34, $res->outputTokens);
        $this->assertFalse($res->refused);
        Http::assertSent(fn ($r) => $r->url() === 'https://api.openai.com/v1/responses'
            && $r['instructions'] === 'sistem' && $r['input'] === 'pesan' && $r['max_output_tokens'] === 100
            && $r->hasHeader('Authorization', 'Bearer test-key'));
    }

    public function test_openai_provider_reports_errors_and_refusals(): void
    {
        config(['ai.max_retries' => 0]);
        Http::fake(['api.openai.com/*' => Http::sequence()
            ->push(['error' => ['message' => 'Invalid API key']], 401)
            ->push([
                'status' => 'completed',
                'output' => [['type' => 'message', 'content' => [['type' => 'refusal', 'refusal' => 'Maaf, tidak bisa.']]]],
                'usage' => ['input_tokens' => 1, 'output_tokens' => 1],
            ])]);
        try {
            (new OpenAiProvider(config('ai.providers.openai')))->generate(new AiRequest('s', 'p', 10));
            $this->fail('Harus melempar exception');
        } catch (AiProviderException $e) {
            $this->assertStringContainsString('Invalid API key', $e->getMessage());
        }

        $res = (new OpenAiProvider(config('ai.providers.openai')))->generate(new AiRequest('s', 'p', 10));
        $this->assertTrue($res->refused);
    }

    public function test_providers_require_api_key(): void
    {
        $this->expectException(AiProviderException::class);
        (new AnthropicProvider(['model' => 'claude-opus-5-5', 'api_key' => null]))->generate(new AiRequest('s', 'p', 10));
    }

    public function test_anthropic_provider_sends_adaptive_thinking_and_reads_text(): void
    {
        $history = [];
        $mock = new MockHandler([
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'id' => 'msg_1', 'type' => 'message', 'role' => 'assistant', 'model' => 'claude-opus-5-5',
                'content' => [
                    ['type' => 'thinking', 'thinking' => 'rahasia', 'signature' => 'sig'],
                    ['type' => 'text', 'text' => 'Halo dari Claude'],
                ],
                'stop_reason' => 'end_turn', 'stop_sequence' => null,
                'usage' => ['input_tokens' => 21, 'output_tokens' => 43],
            ])),
        ]);
        $stack = HandlerStack::create($mock);
        $stack->push(Middleware::history($history));

        $provider = new AnthropicProvider([
            'model' => 'claude-opus-5-5', 'api_key' => 'test-key', 'effort' => 'medium',
            'transporter' => new Client(['handler' => $stack]),
        ]);
        $res = $provider->generate(new AiRequest('sistem', 'pesan', 100));

        $this->assertSame('Halo dari Claude', $res->text);
        $this->assertSame(21, $res->inputTokens);
        $this->assertSame(43, $res->outputTokens);
        $this->assertFalse($res->refused);

        $body = json_decode((string) $history[0]['request']->getBody(), true);
        $this->assertSame('claude-opus-5-5', $body['model']);
        $this->assertSame(['type' => 'adaptive'], $body['thinking']);
        $this->assertSame('medium', $body['output_config']['effort']);
        $this->assertSame('sistem', $body['system']);
        $this->assertSame(100, $body['max_tokens']);
    }
}
