<?php

namespace Tests\Feature;

use App\Modules\Backup\BackupManager;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class DeploySafetyTest extends TestCase
{
    use RefreshDatabase;

    private string $tmpMigrations;

    private int $startedAt = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->startedAt = time() - 1;
        $this->tmpMigrations = sys_get_temp_dir().'/syahara-migrasi-uji-'.uniqid();
        File::ensureDirectoryExists($this->tmpMigrations);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->tmpMigrations);
        foreach (glob(storage_path('app/private/backups').'/syahara-backup-*') ?: [] as $f) {
            if (filemtime($f) >= $this->startedAt) {
                @unlink($f);
            }
        }
        parent::tearDown();
    }

    private function addPendingMigration(): void
    {
        File::put($this->tmpMigrations.'/2099_01_01_000000_create_uji_deploy_table.php', <<<'PHP'
            <?php
            use Illuminate\Database\Migrations\Migration;
            use Illuminate\Database\Schema\Blueprint;
            use Illuminate\Support\Facades\Schema;
            return new class extends Migration {
                public function up(): void { Schema::create('uji_deploy', fn (Blueprint $t) => $t->id()); }
                public function down(): void { Schema::dropIfExists('uji_deploy'); }
            };
            PHP);
        $this->app->make(Migrator::class)->path($this->tmpMigrations);
    }

    private function backupsSinceStart(): array
    {
        return array_values(array_filter(
            glob(storage_path('app/private/backups').'/syahara-backup-*-otomatis-sebelum-migrasi.zip') ?: [],
            fn ($f) => filemtime($f) >= $this->startedAt,
        ));
    }

    public function test_up_to_date_database_does_nothing(): void
    {
        $this->artisan('syahara:migrasi-aman', ['--tunggu' => 0])
            ->expectsOutputToContain('tidak ada migrasi baru')
            ->assertSuccessful();

        $this->assertSame([], $this->backupsSinceStart());
    }

    public function test_new_migration_is_backed_up_first_then_run(): void
    {
        DB::table('categories')->insert(['id' => '01JTESTKATEGORI00000000000', 'name' => 'Uji', 'slug' => 'uji', 'created_at' => now(), 'updated_at' => now()]);
        $this->addPendingMigration();

        $this->artisan('syahara:migrasi-aman', ['--tunggu' => 0])
            ->expectsOutputToContain('Backup sebelum migrasi dibuat')
            ->assertSuccessful();

        $this->assertTrue(Schema::hasTable('uji_deploy'));
        $this->assertCount(1, $this->backupsSinceStart());
    }

    public function test_failed_backup_blocks_migration(): void
    {
        $this->addPendingMigration();
        $this->mock(BackupManager::class)->shouldReceive('create')->andThrow(new RuntimeException('disk penuh'));

        $this->artisan('syahara:migrasi-aman', ['--tunggu' => 0])
            ->expectsOutputToContain('migrasi dibatalkan')
            ->assertFailed();

        $this->assertFalse(Schema::hasTable('uji_deploy'));
    }

    public function test_health_check_also_checks_database(): void
    {
        $this->get('/up')->assertOk();

        DB::shouldReceive('select')->andThrow(new RuntimeException('database mati'));
        $this->get('/up')->assertStatus(500);
    }

    public function test_pages_send_baseline_content_security_policy(): void
    {
        $csp = $this->get('/')->assertOk()->headers->get('Content-Security-Policy');

        $this->assertStringContainsString("frame-ancestors 'self'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("form-action 'self'", $csp);
    }
}
