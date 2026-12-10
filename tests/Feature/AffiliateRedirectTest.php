<?php

namespace Tests\Feature;

use App\Models\AffiliateLink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AffiliateRedirectTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_link_redirects_and_records_click(): void
    {
        $link = AffiliateLink::factory()->create();

        $this->get('/go/'.$link->id, ['Referer' => 'https://syahara.my.id/produk/x', 'User-Agent' => 'Mozilla/5.0 Chrome/130'])
            ->assertRedirect('https://s.shopee.co.id/abc123')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $this->assertDatabaseHas('affiliate_clicks', [
            'affiliate_link_id' => $link->id,
            'referrer' => 'https://syahara.my.id/produk/x',
        ]);
    }

    public function test_logged_in_team_clicks_are_not_counted(): void
    {
        $link = AffiliateLink::factory()->create();

        $this->actingAs(User::factory()->create())->get('/go/'.$link->id)->assertRedirect();
        $this->assertDatabaseCount('affiliate_clicks', 0);
    }

    public function test_inactive_link_returns_404(): void
    {
        $link = AffiliateLink::factory()->create(['status' => 'inactive']);

        $this->get('/go/'.$link->id)->assertNotFound();
    }

    public function test_link_of_draft_product_returns_404(): void
    {
        $link = AffiliateLink::factory()->create();
        $link->product->update(['status' => 'draft']);

        $this->get('/go/'.$link->id)->assertNotFound();
    }

    public function test_link_to_disallowed_domain_is_never_followed(): void
    {
        // Misalnya URL diubah langsung di database ke domain lain.
        $link = AffiliateLink::factory()->create(['affiliate_url' => 'https://evil.example.com/phish']);

        $this->get('/go/'.$link->id)->assertNotFound();
        $this->assertDatabaseCount('affiliate_clicks', 0);
    }

    public function test_unknown_link_returns_404(): void
    {
        $this->get('/go/tidak-ada')->assertNotFound();
    }
}
