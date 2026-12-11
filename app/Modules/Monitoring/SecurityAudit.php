<?php

namespace App\Modules\Monitoring;

use App\Enums\UserRole;
use App\Models\SecurityEvent;
use App\Models\User;
use App\Modules\Security\Captcha;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Pemeriksaan keamanan konfigurasi + ringkasan kejadian keamanan. */
class SecurityAudit
{
    /** @return list<array{name: string, status: string, value: string, hint: string}> */
    public function configChecks(): array
    {
        $prod = app()->isProduction();
        $https = str_starts_with((string) config('app.url'), 'https://');
        $demo = User::where('email', 'like', '%@example.test')->where('status', 'active')->count();
        $owners = User::where('role', UserRole::Owner)->where('status', 'active')->count();

        $rows = [
            ['Mode debug (APP_DEBUG)', config('app.debug') ? ($prod ? 'fail' : 'warn') : 'ok',
                config('app.debug') ? 'Aktif' : 'Mati', config('app.debug') ? 'Wajib APP_DEBUG=false di server produksi: detail error bisa membocorkan data.' : ''],
            ['Lingkungan (APP_ENV)', $prod ? 'ok' : 'warn', (string) config('app.env'), $prod ? '' : 'Di server produksi isi APP_ENV=production.'],
            ['Kunci aplikasi (APP_KEY)', config('app.key') ? 'ok' : 'fail', config('app.key') ? 'Terisi' : 'Kosong', config('app.key') ? '' : 'Jalankan php artisan key:generate.'],
            ['HTTPS (APP_URL)', $https ? 'ok' : ($prod ? 'fail' : 'warn'), $https ? 'https' : 'http', $https ? '' : 'Pakai alamat https:// agar login dan cookie terenkripsi.'],
            ['Cookie aman (Secure)', config('session.secure') ? 'ok' : ($prod ? 'fail' : 'warn'), config('session.secure') ? 'Aktif' : 'Mati', config('session.secure') ? '' : 'Aktif otomatis di production; atau isi SESSION_SECURE_COOKIE=true.'],
            ['Captcha login', Captcha::enabled() ? 'ok' : ($prod ? 'fail' : 'warn'), Captcha::enabled() ? 'Aktif' : 'Mati',
                Captcha::enabled() ? '' : (Captcha::supported() ? 'Isi CAPTCHA_ENABLED=true.' : 'Ekstensi PHP GD belum terpasang; build ulang image Docker terbaru.')],
            ['Akun contoh (@example.test)', $demo > 0 ? ($prod ? 'fail' : 'warn') : 'ok', $demo > 0 ? "{$demo} akun aktif" : 'Tidak ada',
                $demo > 0 ? 'Nonaktifkan/hapus akun contoh sebelum online (password-nya umum).' : ''],
            ['Jumlah pemilik (owner) aktif', $owners === 1 ? 'ok' : 'warn', (string) $owners, $owners === 1 ? '' : 'Sebaiknya tepat 1 owner aktif; beri peran admin untuk yang lain.'],
        ];

        return array_map(fn ($r) => ['name' => $r[0], 'status' => $r[1], 'value' => $r[2], 'hint' => $r[3]], $rows);
    }

    /** @return array<string, int> jumlah per jenis kejadian dalam N jam terakhir */
    public function counts(int $hours = 24): array
    {
        $counts = SecurityEvent::where('created_at', '>=', now()->subHours($hours))
            ->toBase()->groupBy('type')->select('type', DB::raw('count(*) as total'))->pluck('total', 'type');

        return collect([SecurityEvent::LOGIN_FAILED, SecurityEvent::CAPTCHA_FAILED, SecurityEvent::LOCKED_OUT, SecurityEvent::ACCESS_DENIED, SecurityEvent::LOGIN_SUCCESS])
            ->mapWithKeys(fn ($t) => [$t => (int) ($counts[$t] ?? 0)])->all();
    }

    /** IP dengan percobaan gagal terbanyak (login/captcha/terkunci). */
    public function topIps(int $hours = 24, int $limit = 5): Collection
    {
        return SecurityEvent::whereIn('type', [SecurityEvent::LOGIN_FAILED, SecurityEvent::CAPTCHA_FAILED, SecurityEvent::LOCKED_OUT])
            ->where('created_at', '>=', now()->subHours($hours))
            ->toBase()->groupBy('ip')->select('ip', DB::raw('count(*) as total'), DB::raw('max(created_at) as last_at'))
            ->orderByDesc('total')->limit($limit)->get();
    }

    /** Status keseluruhan: aman / perlu perhatian / bahaya. */
    public static function overall(array $checks): string
    {
        $statuses = array_column($checks, 'status');

        return in_array('fail', $statuses, true) ? 'fail' : (in_array('warn', $statuses, true) ? 'warn' : 'ok');
    }
}
