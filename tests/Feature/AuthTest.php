<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_studio(): void
    {
        $this->get('/studio')->assertRedirect('/login');
    }

    public function test_user_can_login_and_logout(): void
    {
        $user = User::factory()->create(['password' => 'rahasia-panjang-123']);

        $this->withCaptcha()->post('/login', ['captcha' => 'TES23', 'email' => $user->email, 'password' => 'rahasia-panjang-123'])
            ->assertRedirect(route('studio.dashboard'));
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_wrong_password_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->withCaptcha()->post('/login', ['captcha' => 'TES23', 'email' => $user->email, 'password' => 'salah'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = User::factory()->inactive()->create(['password' => 'rahasia-panjang-123']);

        $this->withCaptcha()->post('/login', ['captcha' => 'TES23', 'email' => $user->email, 'password' => 'rahasia-panjang-123'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_is_rate_limited(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 5) as $i) {
            $this->withCaptcha()->post('/login', ['captcha' => 'TES23', 'email' => $user->email, 'password' => 'salah']);
        }

        $this->withCaptcha()->post('/login', ['captcha' => 'TES23', 'email' => $user->email, 'password' => 'salah'])->assertSessionHasErrors('email');
        $this->assertStringContainsString('Terlalu banyak percobaan login', session('errors')->first('email'));
    }

    public function test_editor_cannot_manage_catalog(): void
    {
        $editor = User::factory()->role(UserRole::Editor)->create();

        $this->actingAs($editor)->get('/studio')->assertOk();
        $this->actingAs($editor)->get('/studio/produk')->assertForbidden();
        $this->actingAs($editor)->get('/studio/kategori')->assertForbidden();
    }

    public function test_admin_can_open_all_studio_pages(): void
    {
        $admin = User::factory()->role(UserRole::Admin)->create();

        foreach (['/studio', '/studio/produk', '/studio/produk/baru', '/studio/kategori', '/studio/brand', '/studio/program-affiliate'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }
}
