<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\Studio\AffiliateManager;
use App\Models\AffiliateClick;
use App\Models\AffiliateLink;
use App\Models\AffiliateProgram;
use App\Models\ClickDailyStat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class AffiliateManagerTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_shows_stale_links_and_marks_checked(): void
    {
        $this->actingAs(User::factory()->create());
        $stale = AffiliateLink::factory()->create(['checked_at' => now()->subDays(45)]);
        $fresh = AffiliateLink::factory()->create(['checked_at' => now()]);

        Livewire::test(AffiliateManager::class)
            ->set('onlyStale', true)
            ->assertSee($stale->product->name)
            ->assertDontSee($fresh->product->name)
            ->call('markChecked', $stale->id)
            ->assertSee('ditandai sudah dicek');

        $this->assertTrue($stale->fresh()->checked_at->isToday());
    }

    public function test_commission_can_be_recorded_once_per_order(): void
    {
        $this->actingAs(User::factory()->create());
        $program = AffiliateProgram::factory()->create();

        Livewire::test(AffiliateManager::class)
            ->set('tab', 'komisi')->set('program_id', $program->id)
            ->set('order_reference', 'ORD-1')->set('commission', '4500')
            ->call('saveConversion')->assertHasNoErrors();

        Livewire::test(AffiliateManager::class)
            ->set('program_id', $program->id)->set('order_reference', 'ORD-1')->set('commission', '4500')
            ->call('saveConversion')->assertHasErrors(['order_reference' => 'unique']);

        $this->assertDatabaseHas('affiliate_conversions', ['order_reference' => 'ORD-1', 'status' => 'pending']);
    }

    public function test_editor_cannot_open_affiliate_manager(): void
    {
        $this->actingAs(User::factory()->role(UserRole::Editor)->create())->get('/studio/affiliate')->assertForbidden();
    }

    public function test_bot_clicks_are_not_recorded(): void
    {
        $link = AffiliateLink::factory()->create();

        $this->get('/go/'.$link->id, ['User-Agent' => 'Mozilla/5.0 (compatible; Googlebot/2.1)'])->assertRedirect();
        $this->get('/go/'.$link->id, ['User-Agent' => ''])->assertRedirect();
        $this->assertDatabaseCount('affiliate_clicks', 0);

        $this->get('/go/'.$link->id, ['User-Agent' => 'Mozilla/5.0 (Linux; Android 14) Chrome/130 Mobile'])->assertRedirect();
        $this->assertDatabaseCount('affiliate_clicks', 1);
    }

    public function test_daily_summary_uses_jakarta_days_and_prunes_old_raw_clicks(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-10 03:00:00', 'UTC')); // 10:00 WIB
        $link = AffiliateLink::factory()->create();

        // 23:30 UTC tgl 9 = 06:30 WIB tgl 10 → dihitung untuk tanggal 10.
        $link->clicks()->create(['clicked_at' => Carbon::parse('2026-12-09 23:30:00', 'UTC')]);
        $link->clicks()->create(['clicked_at' => Carbon::parse('2026-12-10 02:00:00', 'UTC')]);
        $link->clicks()->create(['clicked_at' => Carbon::parse('2026-12-09 10:00:00', 'UTC')]);
        $link->clicks()->create(['clicked_at' => now()->subDays(200)]);

        $this->artisan('syahara:rekap-klik')->assertSuccessful();

        $this->assertSame(2, ClickDailyStat::where('date', '2026-12-10')->value('clicks'));
        $this->assertSame(1, ClickDailyStat::where('date', '2026-12-09')->value('clicks'));
        $this->assertSame(3, AffiliateClick::count());

        // Dijalankan ulang tidak menggandakan angka.
        $this->artisan('syahara:rekap-klik')->assertSuccessful();
        $this->assertSame(2, ClickDailyStat::where('date', '2026-12-10')->value('clicks'));
        Carbon::setTestNow();
    }
}
