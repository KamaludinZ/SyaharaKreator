<?php

namespace Tests\Feature;

use App\Enums\ActiveStatus;
use App\Enums\UserRole;
use App\Livewire\Studio\Analytics;
use App\Livewire\Studio\Settings;
use App\Livewire\Studio\Users;
use App\Models\AffiliateClick;
use App\Models\AffiliateLink;
use App\Models\ClickDailyStat;
use App\Models\SiteSetting;
use App\Models\User;
use App\Modules\Analytics\ClickReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class Sprint5Test extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_are_sent(): void
    {
        $this->get('/')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy');
    }

    public function test_settings_are_validated_and_saved(): void
    {
        $this->actingAs(User::factory()->role(UserRole::Admin)->create());

        Livewire::test(Settings::class)
            ->set('ga4_measurement_id', 'bukan-id')
            ->set('adsense_enabled', true)
            ->call('save')
            ->assertHasErrors(['ga4_measurement_id', 'adsense_client']);

        Livewire::test(Settings::class)
            ->set('ga4_measurement_id', 'g-abc1234')
            ->set('gsc_verification', 'abcDEF123_-xyz')
            ->set('adsense_client', 'ca-pub-1234567890123456')
            ->set('adsense_enabled', true)
            ->set('contact_email', 'halo@syahara.my.id')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Pengaturan disimpan');

        $this->assertSame('G-ABC1234', SiteSetting::get('ga4_measurement_id'));
        $this->assertSame('1', SiteSetting::get('adsense_enabled'));

        $this->get('/ads.txt')->assertOk()->assertSee('google.com, pub-1234567890123456, DIRECT, f08c47fec0942fa0');
        $this->get('/kontak')->assertSee('halo@syahara.my.id');
        // Verifikasi Search Console selalu tampil; GA4/AdSense hanya di production.
        $this->get('/')->assertSee('google-site-verification', false)->assertDontSee('googletagmanager', false);
    }

    public function test_tracking_scripts_only_in_production(): void
    {
        SiteSetting::put('ga4_measurement_id', 'G-ABC1234');
        SiteSetting::put('adsense_client', 'ca-pub-1234567890123456');
        SiteSetting::put('adsense_enabled', '1');
        $this->app['env'] = 'production';

        $this->get('/')->assertSee('googletagmanager.com/gtag/js?id=G-ABC1234', false)->assertSee('adsbygoogle', false);

        SiteSetting::put('adsense_enabled', '0');
        $this->get('/')->assertDontSee('adsbygoogle', false);
    }

    public function test_ads_txt_404_without_client(): void
    {
        $this->get('/ads.txt')->assertNotFound();
    }

    public function test_editor_cannot_open_settings_analytics_or_users(): void
    {
        $this->actingAs(User::factory()->role(UserRole::Editor)->create());
        $this->get('/studio/pengaturan')->assertForbidden();
        $this->get('/studio/analytics')->assertForbidden();
        $this->get('/studio/pengguna')->assertForbidden();
    }

    public function test_admin_cannot_manage_users_but_owner_can(): void
    {
        $this->actingAs(User::factory()->role(UserRole::Admin)->create());
        $this->get('/studio/pengguna')->assertForbidden();
        $this->get('/studio/pengaturan')->assertOk();

        $this->actingAs(User::factory()->create());
        $this->get('/studio/pengguna')->assertOk();
    }

    public function test_owner_creates_user_and_cannot_remove_last_owner(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner);

        Livewire::test(Users::class)
            ->set('name', 'Penulis')
            ->set('email', 'Penulis@Example.test')
            ->set('role', 'editor')
            ->set('password', 'pendek')
            ->call('create')
            ->assertHasErrors('password')
            ->set('password', 'sandi-yang-panjang-123')
            ->call('create')
            ->assertHasNoErrors();

        $editor = User::where('email', 'penulis@example.test')->sole();
        $this->assertSame(UserRole::Editor, $editor->role);

        Livewire::test(Users::class)
            ->call('changeRole', $owner->id, 'editor')
            ->assertSee('minimal satu owner');
        $this->assertSame(UserRole::Owner, $owner->fresh()->role);

        Livewire::test(Users::class)->call('toggleStatus', $owner->id)->assertSee('akun sendiri');

        Livewire::test(Users::class)->call('toggleStatus', $editor->id);
        $this->assertSame(ActiveStatus::Inactive, $editor->fresh()->status);

        Livewire::test(Users::class)->call('changeRole', $editor->id, 'admin');
        $this->assertSame(UserRole::Admin, $editor->fresh()->role);
    }

    public function test_click_report_combines_summaries_and_raw_clicks(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-10 05:00', 'UTC')); // 12:00 WIB
        $link = AffiliateLink::factory()->create();

        // Kemarin sudah direkap: 7 klik (data mentah kemarin tidak boleh dihitung dua kali).
        ClickDailyStat::create(['date' => '2026-12-09', 'link_id' => $link->id, 'clicks' => 7]);
        AffiliateClick::create(['affiliate_link_id' => $link->id, 'clicked_at' => Carbon::parse('2026-12-09 03:00', 'UTC')]);
        // Hari ini belum direkap: 2 klik mentah. 2026-12-09 18:00 UTC = 10 Des 01:00 WIB.
        AffiliateClick::create(['affiliate_link_id' => $link->id, 'clicked_at' => Carbon::parse('2026-12-09 18:00', 'UTC')]);
        AffiliateClick::create(['affiliate_link_id' => $link->id, 'clicked_at' => Carbon::parse('2026-12-10 04:00', 'UTC')]);

        $report = new ClickReport(7);
        $this->assertCount(7, $report->daily);
        $this->assertSame(7, $report->daily['2026-12-09']);
        $this->assertSame(2, $report->daily['2026-12-10']);
        $this->assertSame(9, $report->total());
        $this->assertSame(9, $report->perLink[$link->id]);

        $this->actingAs(User::factory()->create());
        Livewire::test(Analytics::class)
            ->assertSee($link->product->name)
            ->set('days', 999)
            ->assertSet('days', 30);

        Carbon::setTestNow();
    }

    public function test_dashboard_shows_ai_budget(): void
    {
        $this->actingAs(User::factory()->role(UserRole::Editor)->create());
        $this->get('/studio')->assertOk()->assertSee('Biaya AI bulan ini');
    }

    public function test_analytics_page_handles_bad_range_in_url(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get('/studio/analytics?hari=abc')->assertOk();
        $this->get('/studio/analytics?hari=7')->assertOk()->assertSee('Klik affiliate per hari');
    }
}
