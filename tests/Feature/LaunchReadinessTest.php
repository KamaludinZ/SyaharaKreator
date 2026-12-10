<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaunchReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_fails_outside_production_and_without_owner(): void
    {
        $this->artisan('syahara:cek-kesiapan')
            ->expectsOutputToContain('APP_ENV belum "production"')
            ->expectsOutputToContain('Belum ada akun owner')
            ->assertFailed();
    }

    public function test_flags_demo_content(): void
    {
        $this->seed(DemoSeeder::class);

        $this->artisan('syahara:cek-kesiapan')
            ->expectsOutputToContain('akun demo')
            ->expectsOutputToContain('[CONTOH]')
            ->assertFailed();
    }

    public function test_passes_with_production_config(): void
    {
        config(['app.debug' => false, 'app.url' => 'https://syahara.my.id']);
        $this->app['env'] = 'production';
        User::factory()->create(['email' => 'pemilik@syahara.my.id']);

        $this->artisan('syahara:cek-kesiapan')
            ->expectsOutputToContain('Tidak ada masalah wajib')
            ->assertSuccessful();
    }
}
