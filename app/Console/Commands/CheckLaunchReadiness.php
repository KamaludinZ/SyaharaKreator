<?php

namespace App\Console\Commands;

use App\Enums\ActiveStatus;
use App\Enums\ArticleStatus;
use App\Enums\PublishStatus;
use App\Enums\UserRole;
use App\Models\AffiliateProgram;
use App\Models\Article;
use App\Models\Product;
use App\Models\SiteSetting;
use App\Models\User;
use App\Modules\AI\AiProviderFactory;
use App\Modules\Security\Captcha;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Cek cepat sebelum website diluncurkan. Tidak mengubah apa pun.
 * Hasil: GAGAL (wajib diperbaiki) atau PERINGATAN (sebaiknya diperbaiki).
 */
class CheckLaunchReadiness extends Command
{
    protected $signature = 'syahara:cek-kesiapan';

    protected $description = 'Periksa kesiapan peluncuran (konfigurasi, akun, konten, layanan)';

    private int $failures = 0;

    public function handle(): int
    {
        $this->info('Cek kesiapan peluncuran SYAHARA KREATOR');
        $this->newLine();

        $this->check(app()->isProduction(), 'APP_ENV = production', 'APP_ENV belum "production" (website akan noindex).');
        $this->check(! config('app.debug'), 'APP_DEBUG = false', 'APP_DEBUG masih true — detail error bisa terlihat publik.');
        $this->check(str_starts_with((string) config('app.url'), 'https://'), 'APP_URL memakai https', 'APP_URL belum https://.');
        $this->check(! empty(config('app.key')), 'APP_KEY terisi', 'APP_KEY kosong. Jalankan php artisan key:generate.');
        $this->check(Captcha::enabled(), 'Captcha login aktif', 'Captcha login mati (CAPTCHA_ENABLED=false atau ekstensi GD belum ada).');
        $this->check(! User::where('email', 'like', '%@example.test')->where('status', 'active')->exists(), 'Tidak ada akun contoh aktif', 'Masih ada akun contoh @example.test yang aktif. Nonaktifkan sebelum online.');
        $this->check(config('queue.default') !== 'sync', 'Queue memakai worker ('.config('queue.default').')', 'QUEUE_CONNECTION=sync — proses AI akan membuat halaman lambat.', warn: true);

        try {
            DB::connection()->getPdo();
            $this->check(true, 'Database terhubung', '');
        } catch (Throwable $e) {
            $this->check(false, '', 'Database tidak bisa dihubungi: '.$e->getMessage());
            $this->summary();

            return self::FAILURE;
        }

        $this->check(
            User::where('role', UserRole::Owner)->where('status', ActiveStatus::Active)->exists(),
            'Ada akun owner aktif',
            'Belum ada akun owner. Jalankan php artisan syahara:buat-user.',
        );
        $this->check(
            ! User::where('email', 'like', '%@example.test')->exists(),
            'Tidak ada akun demo',
            'Ada akun demo (@example.test). Hapus/nonaktifkan sebelum peluncuran.',
        );
        $this->check(
            ! Product::where('name', 'like', '[CONTOH]%')->exists() && ! Article::where('title', 'like', '[CONTOH]%')->exists(),
            'Tidak ada konten contoh',
            'Masih ada produk/artikel [CONTOH]. Hapus sebelum peluncuran.',
        );
        $this->check(AffiliateProgram::where('status', ActiveStatus::Active)->exists(), 'Program affiliate aktif tersedia', 'Belum ada program affiliate aktif.', warn: true);
        $this->check(Product::where('status', PublishStatus::Published)->exists(), 'Ada produk terbit', 'Belum ada produk yang terbit.', warn: true);
        $this->check(Article::where('status', ArticleStatus::Published)->exists(), 'Ada artikel terbit', 'Belum ada artikel yang terbit.', warn: true);

        $this->check((bool) SiteSetting::get('contact_email', config('syahara.contact_email')), 'Email kontak diisi', 'Email kontak kosong (Studio → Pengaturan).', warn: true);
        $this->check((bool) SiteSetting::get('ga4_measurement_id'), 'GA4 diatur', 'GA4 belum diatur (Studio → Pengaturan).', warn: true);
        $this->check((bool) SiteSetting::get('gsc_verification'), 'Search Console diatur', 'Kode verifikasi Search Console belum diisi.', warn: true);

        $ai = collect(array_keys(AiProviderFactory::available()))->filter(fn ($k) => AiProviderFactory::isConfigured($k));
        $this->check($ai->isNotEmpty(), 'API key AI terisi: '.$ai->implode(', '), 'Belum ada API key AI (ANTHROPIC_API_KEY / OPENAI_API_KEY).', warn: true);

        $this->summary();

        return $this->failures > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function check(bool $ok, string $pass, string $problem, bool $warn = false): void
    {
        if ($ok) {
            $this->line("  <fg=green>✔</> {$pass}");
        } elseif ($warn) {
            $this->line("  <fg=yellow>! PERINGATAN</> {$problem}");
        } else {
            $this->failures++;
            $this->line("  <fg=red>✘ GAGAL</> {$problem}");
        }
    }

    private function summary(): void
    {
        $this->newLine();
        $this->failures
            ? $this->error("{$this->failures} hal wajib diperbaiki sebelum peluncuran.")
            : $this->info('Tidak ada masalah wajib. Periksa juga peringatan di atas.');
    }
}
