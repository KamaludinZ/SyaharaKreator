<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\Studio\Backups;
use App\Livewire\Studio\SystemMonitor;
use App\Models\Category;
use App\Models\Product;
use App\Models\SecurityEvent;
use App\Models\User;
use App\Modules\Backup\BackupManager;
use App\Modules\Security\Captcha;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;
use ZipArchive;

class MonitoringBackupTest extends TestCase
{
    use RefreshDatabase;

    private array $createdBackups = [];

    protected function tearDown(): void
    {
        $dir = storage_path('app/private/backups');
        foreach (glob($dir.'/syahara-backup-*') ?: [] as $f) {
            if (filemtime($f) >= $this->startedAt ?? 0) {
                @unlink($f);
            }
        }
        @unlink(storage_path('app/public/uji-backup/contoh.txt'));
        @rmdir(storage_path('app/public/uji-backup'));
        parent::tearDown();
    }

    private int $startedAt = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->startedAt = time() - 1;
    }

    private function owner(): User
    {
        return User::factory()->role(UserRole::Owner)->create(['password' => 'rahasia-panjang-123']);
    }

    // ---------- Captcha ----------

    public function test_captcha_image_is_png_and_not_cached(): void
    {
        $res = $this->get('/login/captcha')->assertOk();
        $this->assertSame('image/png', $res->headers->get('Content-Type'));
        $this->assertStringContainsString('no-store', $res->headers->get('Cache-Control'));
        $this->assertStringStartsWith("\x89PNG", $res->getContent());
        $this->assertIsArray(session(Captcha::SESSION_KEY));
    }

    public function test_login_requires_correct_captcha_and_logs_failure(): void
    {
        $user = User::factory()->create(['password' => 'rahasia-panjang-123']);

        $this->post('/login', ['email' => $user->email, 'password' => 'rahasia-panjang-123'])->assertSessionHasErrors('captcha');
        $this->withCaptcha('ABC23')->post('/login', ['email' => $user->email, 'password' => 'rahasia-panjang-123', 'captcha' => 'ZZZ99'])
            ->assertSessionHasErrors('captcha');
        $this->assertGuest();
        $this->assertDatabaseHas('security_events', ['type' => SecurityEvent::CAPTCHA_FAILED, 'email' => $user->email]);

        // Huruf kecil & spasi tetap diterima.
        $this->withCaptcha('ABC23')->post('/login', ['email' => $user->email, 'password' => 'rahasia-panjang-123', 'captcha' => ' abc 23 '])
            ->assertRedirect(route('studio.dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('security_events', ['type' => SecurityEvent::LOGIN_SUCCESS, 'user_id' => $user->id]);
    }

    public function test_captcha_is_single_use_and_expires(): void
    {
        $captcha = app(Captcha::class);
        $captcha->put('QWE45');
        $this->assertTrue($captcha->check('QWE45'));
        $this->assertFalse($captcha->check('QWE45'), 'kode tidak boleh dipakai dua kali');

        $captcha->put('QWE45');
        $this->travel(6)->minutes();
        $this->assertFalse($captcha->check('QWE45'), 'kode kedaluwarsa setelah 5 menit');
    }

    public function test_wrong_password_and_forbidden_access_are_logged(): void
    {
        $user = User::factory()->create();
        $this->withCaptcha()->post('/login', ['email' => $user->email, 'password' => 'salah', 'captcha' => 'TES23']);
        $this->assertDatabaseHas('security_events', ['type' => SecurityEvent::LOGIN_FAILED, 'email' => $user->email]);

        $editor = User::factory()->role(UserRole::Editor)->create();
        $this->actingAs($editor)->get('/studio/monitoring')->assertForbidden();
        $this->assertDatabaseHas('security_events', ['type' => SecurityEvent::ACCESS_DENIED, 'user_id' => $editor->id, 'path' => '/studio/monitoring']);
    }

    // ---------- Monitoring ----------

    public function test_admin_sees_system_and_security_monitoring(): void
    {
        $admin = User::factory()->role(UserRole::Admin)->create();
        SecurityEvent::create(['type' => SecurityEvent::LOGIN_FAILED, 'email' => 'x@y.id', 'ip' => '203.0.113.9']);

        $this->actingAs($admin)->get('/studio/monitoring')->assertOk()
            ->assertSee('Database')->assertSee('Ruang disk')->assertSee('Penjadwal');
        $this->actingAs($admin)->get('/studio/monitoring?tab=keamanan')->assertOk()
            ->assertSee('Mode debug')->assertSee('203.0.113.9')->assertSee('Login gagal');

        Livewire::actingAs($admin)->test(SystemMonitor::class)
            ->set('tab', 'keamanan')->set('type', SecurityEvent::LOGIN_FAILED)->assertSee('x@y.id')
            ->set('type', 'bukan-jenis')->assertSet('type', '');
    }

    public function test_only_owner_can_open_backups(): void
    {
        $this->actingAs(User::factory()->role(UserRole::Admin)->create())->get('/studio/backup')->assertForbidden();
        $this->actingAs(User::factory()->role(UserRole::Admin)->create())->get('/studio/backup/syahara-backup-20260101-000000.zip/unduh')->assertForbidden();
        $this->actingAs($this->owner())->get('/studio/backup')->assertOk()->assertSee('Buat backup sekarang');
    }

    // ---------- Backup & restore ----------

    public function test_backup_and_restore_roundtrip_including_files(): void
    {
        $owner = $this->owner();
        $parent = Category::factory()->create(['name' => 'Induk']);
        $child = Category::factory()->create(['name' => 'Anak', 'parent_id' => $parent->id]);
        $product = Product::factory()->create(['name' => 'Produk Asli', 'category_id' => $child->id]);
        File::ensureDirectoryExists(storage_path('app/public/uji-backup'));
        file_put_contents(storage_path('app/public/uji-backup/contoh.txt'), 'isi asli');

        $backups = app(BackupManager::class);
        $name = $backups->create();
        $manifest = $backups->inspect($backups->path($name));
        $this->assertSame(1, $manifest['tables']['products']);

        // Ubah data setelah backup.
        $product->delete();
        Product::factory()->create(['name' => 'Produk Baru']);
        file_put_contents(storage_path('app/public/uji-backup/contoh.txt'), 'isi berubah');

        $backups->restore($name);

        $this->assertDatabaseHas('products', ['id' => $product->id, 'name' => 'Produk Asli']);
        $this->assertDatabaseMissing('products', ['name' => 'Produk Baru']);
        $this->assertSame($parent->id, Category::find($child->id)->parent_id);
        $this->assertDatabaseHas('users', ['id' => $owner->id]);
        $this->assertSame('isi asli', file_get_contents(storage_path('app/public/uji-backup/contoh.txt')));
    }

    public function test_restore_from_ui_requires_confirmation_and_password(): void
    {
        $owner = $this->owner();
        $name = app(BackupManager::class)->create();

        Livewire::actingAs($owner)->test(Backups::class)
            ->call('askRestore', $name)->assertSet('restoreName', $name)
            ->set('confirmText', 'pulihkan')->set('password', 'rahasia-panjang-123')->call('restore')->assertHasErrors('confirmText')
            ->set('confirmText', 'PULIHKAN')->set('password', 'salah')->call('restore')->assertHasErrors('password')
            ->set('password', 'rahasia-panjang-123')->call('restore')->assertHasNoErrors()->assertSet('restoreName', null);

        $this->assertDatabaseHas('security_events', ['type' => SecurityEvent::BACKUP_RESTORED]);
        $this->assertTrue(collect(app(BackupManager::class)->list())->contains(fn ($b) => str_contains($b['name'], 'sebelum-pulihkan')));
    }

    public function test_download_and_invalid_names(): void
    {
        $owner = $this->owner();
        $name = app(BackupManager::class)->create();

        $this->actingAs($owner)->get("/studio/backup/{$name}/unduh")->assertOk()->assertDownload($name);
        $this->actingAs($owner)->get('/studio/backup/syahara-backup-20200101-000000.zip/unduh')->assertNotFound();
        $this->actingAs($owner)->get('/studio/backup/..%2F.env/unduh')->assertNotFound();
        $this->expectException(RuntimeException::class);
        app(BackupManager::class)->path('../.env');
    }

    public function test_malicious_or_foreign_zip_is_rejected(): void
    {
        $backups = app(BackupManager::class);
        $evil = tempnam(sys_get_temp_dir(), 'bk').'.zip';
        $zip = new ZipArchive;
        $zip->open($evil, ZipArchive::CREATE);
        $zip->addFromString('manifest.json', json_encode(['app' => 'syahara-kreator', 'format' => 1, 'migrations' => [], 'tables' => []]));
        $zip->addFromString('files/../../.env', 'x');
        $zip->close();

        try {
            $backups->inspect($evil);
            $this->fail('zip slip harus ditolak');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('tidak dikenali', $e->getMessage());
        }

        $foreign = tempnam(sys_get_temp_dir(), 'bk').'.zip';
        $zip = new ZipArchive;
        $zip->open($foreign, ZipArchive::CREATE);
        $zip->addFromString('manifest.json', '{"app":"lain"}');
        $zip->close();
        $this->expectExceptionMessage('bukan backup SYAHARA');
        $backups->inspect($foreign);
    }

    public function test_upload_validates_backup_file(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner)->post('/studio/backup/unggah', [
            'backup' => UploadedFile::fake()->createWithContent('x.zip', 'bukan zip'),
        ])->assertSessionHas('error');

        $name = app(BackupManager::class)->create();
        $copy = tempnam(sys_get_temp_dir(), 'up');
        copy(app(BackupManager::class)->path($name), $copy);
        $this->actingAs($owner)->post('/studio/backup/unggah', [
            'backup' => new UploadedFile($copy, 'cadangan.zip', 'application/zip', null, true),
        ])->assertSessionHas('status');
        $this->assertTrue(collect(app(BackupManager::class)->list())->contains(fn ($b) => str_ends_with($b['name'], '-unggahan.zip')));
    }

    public function test_automatic_backup_command_prunes_old_files(): void
    {
        config(['syahara.backup.keep' => 2]);
        $dir = app(BackupManager::class)->directory();
        foreach (['20200101-000000', '20200102-000000', '20200103-000000'] as $i => $stamp) {
            $f = "{$dir}/syahara-backup-{$stamp}-otomatis.zip";
            file_put_contents($f, 'lama');
            touch($f, time() - 1000 + $i);
        }
        $this->artisan('syahara:backup --otomatis')->assertSuccessful();
        $auto = collect(app(BackupManager::class)->list())->where('auto', true);
        $this->assertCount(2, $auto);
        foreach (glob("{$dir}/syahara-backup-2020*") ?: [] as $f) {
            @unlink($f);
        }
    }
}
