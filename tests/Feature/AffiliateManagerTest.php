<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\Studio\AffiliateManager;
use App\Models\AffiliateClick;
use App\Models\AffiliateConversion;
use App\Models\AffiliateLink;
use App\Models\AffiliateProgram;
use App\Models\ClickDailyStat;
use App\Models\User;
use App\Support\Money;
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

    public function test_days_missed_while_scheduler_was_down_are_still_summarized(): void
    {
        $link = AffiliateLink::factory()->create();
        Carbon::setTestNow(Carbon::parse('2026-12-01 05:00:00', 'UTC'));
        $this->artisan('syahara:rekap-klik')->assertSuccessful();

        // Scheduler mati 6 hari; klik tetap terjadi.
        $link->clicks()->create(['clicked_at' => Carbon::parse('2026-12-03 05:00:00', 'UTC')]);
        $link->clicks()->create(['clicked_at' => Carbon::parse('2026-12-04 05:00:00', 'UTC')]);

        Carbon::setTestNow(Carbon::parse('2026-12-08 05:00:00', 'UTC'));
        $link->clicks()->create(['clicked_at' => now()]);
        ClickDailyStat::create(['date' => '2026-12-01', 'link_id' => $link->id, 'clicks' => 0]);
        $this->artisan('syahara:rekap-klik')->assertSuccessful();

        $this->assertSame(1, ClickDailyStat::where('date', '2026-12-03')->value('clicks'));
        $this->assertSame(1, ClickDailyStat::where('date', '2026-12-04')->value('clicks'));
        $this->assertSame(1, ClickDailyStat::where('date', '2026-12-08')->value('clicks'));
        Carbon::setTestNow();
    }

    public function test_link_cannot_be_reactivated_when_domain_not_allowed(): void
    {
        $this->actingAs(User::factory()->create());
        $link = AffiliateLink::factory()->create(['status' => 'inactive', 'affiliate_url' => 'https://evil.example.com/x']);

        Livewire::test(AffiliateManager::class)->call('toggleLink', $link->id)->assertSee('tidak diizinkan');
        $this->assertSame('inactive', $link->fresh()->status->value);
    }

    public function test_real_phone_named_cubot_is_counted_but_whatsapp_preview_is_not(): void
    {
        $link = AffiliateLink::factory()->create();

        $this->get('/go/'.$link->id, ['User-Agent' => 'WhatsApp/2.23.20.0 A'])->assertRedirect();
        $this->assertDatabaseCount('affiliate_clicks', 0);

        $this->get('/go/'.$link->id, ['User-Agent' => 'Mozilla/5.0 (Linux; Android 10; CUBOT X30) Chrome/120 Mobile'])->assertRedirect();
        $this->assertDatabaseCount('affiliate_clicks', 1);
    }

    public function test_invalid_conversion_status_is_rejected_gracefully(): void
    {
        $this->actingAs(User::factory()->create());
        $program = AffiliateProgram::factory()->create();
        $c = AffiliateConversion::create(['program_id' => $program->id, 'order_reference' => 'X', 'commission' => '1000.50', 'reported_at' => '2026-12-01']);

        Livewire::test(AffiliateManager::class)->set('tab', 'komisi')->call('setConversionStatus', $c->id, 'foo')->assertSee('tidak dikenal');
        $this->assertSame('pending', $c->fresh()->status->value);
    }

    public function test_money_formatting_uses_decimal_strings(): void
    {
        $this->assertSame('Rp1.234.568', Money::idr('1234567.50'));
        $this->assertSame('Rp1.000.000', Money::idr('999999.99'));
        $this->assertSame('Rp0', Money::idr(null));
        $this->assertSame('Rp4.500', Money::idr(4500.0));
    }
}
