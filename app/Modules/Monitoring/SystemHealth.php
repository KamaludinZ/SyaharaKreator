<?php

namespace App\Modules\Monitoring;

use App\Enums\GenerationStatus;
use App\Models\AiGeneration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Pemeriksaan kondisi aplikasi & server. Setiap pemeriksaan menghasilkan:
 * ['name', 'status' => ok|warn|fail|info, 'value', 'hint'].
 * Semua pemeriksaan aman dijalankan berulang dan tidak mengubah data (kecuali kunci cache uji).
 */
class SystemHealth
{
    public const HEARTBEAT_KEY = 'syahara:scheduler-heartbeat';

    /** @return array<string, list<array<string, mixed>>> */
    public function report(): array
    {
        return [
            'Aplikasi' => [$this->database(), $this->cache(), $this->queue(), $this->failedJobs(), $this->scheduler(), $this->aiStuck(), $this->recentErrors()],
            'Server' => [$this->disk(), $this->memory(), $this->load(), $this->uptime(), $this->runtime()],
        ];
    }

    private function check(string $name, string $status, string $value, string $hint = ''): array
    {
        return compact('name', 'status', 'value', 'hint');
    }

    private function timed(callable $fn): array
    {
        $t = hrtime(true);
        $result = $fn();

        return [$result, (hrtime(true) - $t) / 1e6];
    }

    public function database(): array
    {
        try {
            [, $ms] = $this->timed(fn () => DB::select('select 1'));
            $size = '';
            if (DB::getDriverName() === 'pgsql') {
                $bytes = (int) DB::scalar('select pg_database_size(current_database())');
                $size = ' · ukuran '.self::bytes($bytes);
            }

            return $this->check('Database ('.DB::getDriverName().')', $ms > 200 ? 'warn' : 'ok', sprintf('Terhubung · %.1f ms%s', $ms, $size),
                $ms > 200 ? 'Respons database lambat. Cek beban server database.' : '');
        } catch (Throwable $e) {
            return $this->check('Database', 'fail', 'Tidak bisa terhubung', 'Cek container postgres dan variabel DB_* di .env.');
        }
    }

    public function cache(): array
    {
        try {
            $token = bin2hex(random_bytes(4));
            [$ok, $ms] = $this->timed(function () use ($token) {
                Cache::put('syahara:health', $token, 30);

                return Cache::get('syahara:health') === $token;
            });

            return $this->check('Cache ('.config('cache.default').')', $ok ? 'ok' : 'fail', $ok ? sprintf('Normal · %.1f ms', $ms) : 'Gagal baca/tulis',
                $ok ? '' : 'Cek container redis dan CACHE_STORE.');
        } catch (Throwable) {
            return $this->check('Cache', 'fail', 'Tidak bisa diakses', 'Cek container redis dan CACHE_STORE.');
        }
    }

    public function queue(): array
    {
        $conn = config('queue.default');
        try {
            $size = $conn === 'sync' ? 0 : Queue::size();
            $status = $size > 200 ? 'warn' : 'ok';

            return $this->check("Antrean job ({$conn})", $status, number_format($size, 0, ',', '.').' job menunggu',
                $status === 'warn' ? 'Banyak job menumpuk. Pastikan container "worker" berjalan.' : '');
        } catch (Throwable) {
            return $this->check("Antrean job ({$conn})", 'fail', 'Tidak bisa dibaca', 'Cek koneksi antrean (redis/database).');
        }
    }

    public function failedJobs(): array
    {
        try {
            if (! Schema::hasTable('failed_jobs')) {
                return $this->check('Job gagal', 'info', 'Tabel belum ada');
            }
            $day = DB::table('failed_jobs')->where('failed_at', '>=', now()->subDay())->count();
            $total = DB::table('failed_jobs')->count();

            return $this->check('Job gagal', $day > 0 ? 'warn' : 'ok', "{$day} dalam 24 jam · {$total} total",
                $day > 0 ? 'Lihat detail dengan: php artisan queue:failed' : '');
        } catch (Throwable) {
            return $this->check('Job gagal', 'info', 'Tidak bisa dibaca');
        }
    }

    public function scheduler(): array
    {
        $last = Cache::get(self::HEARTBEAT_KEY);
        if (! $last) {
            return $this->check('Penjadwal (scheduler)', 'warn', 'Belum pernah terdeteksi',
                'Pastikan container "scheduler" berjalan (php artisan schedule:work).');
        }
        $age = now()->getTimestamp() - (int) $last;

        return $this->check('Penjadwal (scheduler)', $age > 300 ? 'fail' : 'ok', 'Terakhir aktif '.self::ago($age),
            $age > 300 ? 'Penjadwal berhenti: rekap klik, backup otomatis, dan pembersihan tidak berjalan.' : '');
    }

    public function aiStuck(): array
    {
        try {
            $stuck = AiGeneration::whereIn('status', [GenerationStatus::Queued, GenerationStatus::Running])->where('created_at', '<', now()->subMinutes(30))->count();

            return $this->check('Permintaan AI macet', $stuck > 0 ? 'warn' : 'ok', "{$stuck} permintaan > 30 menit",
                $stuck > 0 ? 'Akan dibersihkan otomatis tiap 10 menit. Cek worker bila terus muncul.' : '');
        } catch (Throwable) {
            return $this->check('Permintaan AI macet', 'info', 'Tidak bisa dibaca');
        }
    }

    public function recentErrors(): array
    {
        $errors = $this->errorLines(50);
        $today = count(array_filter($errors, fn ($e) => str_starts_with($e['time'], now()->format('Y-m-d'))));

        return $this->check('Error aplikasi (log)', $today > 0 ? 'warn' : 'ok', "{$today} error hari ini",
            $today > 0 ? 'Lihat daftar error terbaru di bawah.' : '');
    }

    /**
     * Baris error terbaru dari log Laravel (hanya membaca ~256 KB terakhir agar ringan).
     *
     * @return list<array{time: string, message: string}>
     */
    public function errorLines(int $limit = 10): array
    {
        $file = storage_path('logs/laravel.log');
        if (! is_readable($file) || filesize($file) === 0) {
            return [];
        }
        $size = filesize($file);
        $fh = fopen($file, 'rb');
        fseek($fh, max(0, $size - 262144));
        $chunk = (string) fread($fh, 262144);
        fclose($fh);

        preg_match_all('/^\[(\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2})[^\]]*\] \w+\.(ERROR|CRITICAL|ALERT|EMERGENCY): (.*)$/m', $chunk, $m, PREG_SET_ORDER);
        $rows = array_map(fn ($r) => ['time' => str_replace('T', ' ', $r[1]), 'message' => mb_strimwidth($r[3], 0, 220, '…')], $m);

        return array_slice(array_reverse($rows), 0, $limit);
    }

    public function disk(): array
    {
        $path = storage_path();
        $free = @disk_free_space($path);
        $total = @disk_total_space($path);
        if (! $free || ! $total) {
            return $this->check('Ruang disk', 'info', 'Tidak bisa dibaca');
        }
        $pct = $free / $total * 100;
        $status = $pct < 5 ? 'fail' : ($pct < 15 ? 'warn' : 'ok');

        return $this->check('Ruang disk', $status, sprintf('%s kosong dari %s (%.0f%%)', self::bytes($free), self::bytes($total), $pct),
            $status !== 'ok' ? 'Disk hampir penuh. Hapus backup lama atau tambah kapasitas VPS.' : '') + ['percent' => 100 - $pct];
    }

    public function memory(): array
    {
        $info = @file_get_contents('/proc/meminfo');
        if (! $info || ! preg_match('/MemTotal:\s+(\d+)/', $info, $t) || ! preg_match('/MemAvailable:\s+(\d+)/', $info, $a)) {
            return $this->check('Memori (RAM)', 'info', 'Tidak bisa dibaca di server ini');
        }
        $total = $t[1] * 1024;
        $avail = $a[1] * 1024;
        $usedPct = (1 - $avail / $total) * 100;
        $status = $usedPct > 95 ? 'fail' : ($usedPct > 85 ? 'warn' : 'ok');

        return $this->check('Memori (RAM)', $status, sprintf('%.0f%% terpakai · %s tersedia dari %s', $usedPct, self::bytes($avail), self::bytes($total)),
            $status !== 'ok' ? 'RAM hampir habis. Pertimbangkan menambah RAM atau mengurangi worker.' : '') + ['percent' => $usedPct];
    }

    public function load(): array
    {
        $load = function_exists('sys_getloadavg') ? sys_getloadavg() : false;
        if (! $load) {
            return $this->check('Beban CPU', 'info', 'Tidak bisa dibaca');
        }
        $cpus = max(1, (int) preg_match_all('/^processor\s*:/m', (string) @file_get_contents('/proc/cpuinfo')));
        $ratio = $load[0] / $cpus;
        $status = $ratio > 2 ? 'fail' : ($ratio > 1 ? 'warn' : 'ok');

        return $this->check('Beban CPU', $status, sprintf('%.2f / %.2f / %.2f (1, 5, 15 menit) · %d inti', $load[0], $load[1], $load[2], $cpus),
            $status !== 'ok' ? 'CPU sedang sibuk melebihi jumlah inti.' : '') + ['percent' => min(100, $ratio * 100)];
    }

    public function uptime(): array
    {
        $up = (float) @file_get_contents('/proc/uptime');

        return $up > 0
            ? $this->check('Server menyala sejak', 'info', self::ago((int) $up, false))
            : $this->check('Server menyala sejak', 'info', 'Tidak bisa dibaca');
    }

    public function runtime(): array
    {
        $opcache = function_exists('opcache_get_status') && (@opcache_get_status(false)['opcache_enabled'] ?? false);

        return $this->check('Versi', app()->isProduction() && ! $opcache ? 'warn' : 'info',
            sprintf('PHP %s · Laravel %s · OPcache %s', PHP_VERSION, app()->version(), $opcache ? 'aktif' : 'mati'),
            app()->isProduction() && ! $opcache ? 'Aktifkan OPcache agar aplikasi lebih cepat.' : '');
    }

    public static function bytes(float|int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = 0;
        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }

        return number_format($bytes, $i === 0 ? 0 : 1, ',', '.').' '.$units[$i];
    }

    public static function ago(int $seconds, bool $suffix = true): string
    {
        $text = match (true) {
            $seconds < 60 => $seconds.' detik',
            $seconds < 3600 => intdiv($seconds, 60).' menit',
            $seconds < 86400 => intdiv($seconds, 3600).' jam',
            default => intdiv($seconds, 86400).' hari',
        };

        return $suffix ? $text.' lalu' : $text;
    }
}
