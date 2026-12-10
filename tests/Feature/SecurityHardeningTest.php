<?php

namespace Tests\Feature;

use App\Enums\GenerationStatus;
use App\Enums\UserRole;
use App\Livewire\Studio;
use App\Models\AffiliateClick;
use App\Models\AffiliateLink;
use App\Models\AiGeneration;
use App\Models\ClickDailyStat;
use App\Models\User;
use App\Modules\AI\AiProvider;
use App\Modules\AI\AiProviderFactory;
use App\Modules\AI\AiRequest;
use App\Modules\AI\AiResponse;
use App\Modules\AI\AiStudio;
use App\Modules\AI\AiTask;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    /** Setiap komponen Studio menolak pengguna tanpa hak, bahkan bila dipanggil langsung lewat Livewire. */
    public function test_every_restricted_component_rejects_editor(): void
    {
        $this->actingAs(User::factory()->role(UserRole::Editor)->create());

        foreach ([
            Studio\Categories::class, Studio\Brands::class, Studio\Products\Index::class, Studio\Products\Form::class,
            Studio\AffiliatePrograms::class, Studio\AffiliateManager::class,
            Studio\Analytics::class, Studio\Settings::class, Studio\Users::class,
        ] as $component) {
            Livewire::test($component)->assertForbidden();
        }
    }

    public function test_admin_cannot_use_user_management_component(): void
    {
        $this->actingAs(User::factory()->role(UserRole::Admin)->create());
        Livewire::test(Studio\Users::class)->assertForbidden();
    }

    public function test_inactive_user_is_rejected_everywhere(): void
    {
        $this->actingAs(User::factory()->inactive()->create());

        foreach ([Studio\Articles\Index::class, Studio\MediaLibrary::class, Studio\AiCreator::class, Studio\Research::class] as $component) {
            Livewire::test($component)->assertForbidden();
        }
        $this->get('/studio')->assertRedirect('/login');
    }

    public function test_error_pages_are_indonesian_and_standalone(): void
    {
        $this->get('/halaman-yang-tidak-ada')->assertNotFound()->assertSee('Halaman tidak ditemukan');
    }

    public function test_private_files_are_not_served(): void
    {
        $this->get('/storage/anything.txt')->assertNotFound();
    }

    public function test_stuck_ai_requests_are_marked_failed(): void
    {
        Queue::fake();
        config(['ai.providers.anthropic.api_key' => 'k']);
        $this->app->instance(AiProviderFactory::class, new class extends AiProviderFactory
        {
            public function make(string $key): AiProvider
            {
                return new class implements AiProvider
                {
                    public function model(): string
                    {
                        return 'x';
                    }

                    public function generate(AiRequest $r): AiResponse
                    {
                        return new AiResponse('ok', 1, 1);
                    }
                };
            }
        });

        $user = User::factory()->create();
        $old = app(AiStudio::class)->start($user, AiTask::Keyword, 'anthropic', ['topic' => 'a']);
        AiGeneration::whereKey($old->id)->update(['created_at' => now()->subHour()]);
        $fresh = app(AiStudio::class)->start($user, AiTask::Keyword, 'anthropic', ['topic' => 'b']);

        $this->artisan('syahara:ai-bersihkan')->expectsOutputToContain('1 permintaan')->assertSuccessful();

        $this->assertSame(GenerationStatus::Failed, $old->fresh()->status);
        $this->assertSame(GenerationStatus::Queued, $fresh->fresh()->status);
    }

    /** Menu ponsel & tombol Bandingkan butuh Alpine.js, yang dimuat lewat script Livewire. */
    public function test_public_pages_load_alpine(): void
    {
        $this->get('/')->assertOk()->assertSee('livewire', false)->assertSee('x-data', false);
    }

    public function test_summarize_clicks_uses_batched_upsert_and_is_idempotent(): void
    {
        $link = AffiliateLink::factory()->create();
        foreach (range(1, 5) as $i) {
            AffiliateClick::create(['affiliate_link_id' => $link->id, 'clicked_at' => now()->subDay()]);
        }

        $this->artisan('syahara:rekap-klik')->assertSuccessful();
        $this->artisan('syahara:rekap-klik')->assertSuccessful();

        $this->assertSame(5, (int) ClickDailyStat::sum('clicks'));
        $this->assertSame(1, ClickDailyStat::where('link_id', $link->id)->count());
    }
}
