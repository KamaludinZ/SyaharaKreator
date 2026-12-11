<?php

namespace App\Modules\Backup;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * Backup & restore tanpa program tambahan (pg_dump tidak diperlukan).
 *
 * Isi file .zip:
 *   manifest.json          info backup (versi, waktu, daftar migrasi, jumlah baris)
 *   db/{tabel}.jsonl       isi setiap tabel, satu baris JSON per record
 *   files/...              salinan file media (storage/app/public)
 *
 * Restore mengganti SELURUH isi database & file media dengan isi backup, di dalam satu transaksi database.
 * Sebelum restore, backup pengaman dibuat otomatis.
 */
class BackupManager
{
    public const FORMAT = 1;

    public const APP_ID = 'syahara-kreator';

    public const NAME_PATTERN = '/^syahara-backup-\d{8}-\d{6}(-[a-z0-9-]{1,40})?\.zip$/';

    /** Tabel sistem yang tidak perlu dicadangkan (sesi, cache, antrean, migrasi). */
    public const EXCLUDED = ['migrations', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'password_reset_tokens'];

    public function directory(): string
    {
        $dir = storage_path('app/private/backups');
        File::ensureDirectoryExists($dir, 0750);

        return $dir;
    }

    public function path(string $name): string
    {
        if (! preg_match(self::NAME_PATTERN, $name)) {
            throw new RuntimeException('Nama file backup tidak valid.');
        }
        $path = $this->directory().DIRECTORY_SEPARATOR.$name;
        if (! is_file($path)) {
            throw new RuntimeException('File backup tidak ditemukan.');
        }

        return $path;
    }

    /** @return Collection<int, array{name: string, size: int, created_at: Carbon, auto: bool}> */
    public function list(): Collection
    {
        return collect(File::files($this->directory()))
            ->filter(fn ($f) => preg_match(self::NAME_PATTERN, $f->getFilename()))
            ->map(fn ($f) => [
                'name' => $f->getFilename(),
                'size' => $f->getSize(),
                'created_at' => Carbon::createFromTimestamp($f->getMTime()),
                'auto' => str_contains($f->getFilename(), '-otomatis'),
            ])
            ->sortByDesc('created_at')->values();
    }

    /** @return list<string> tabel aplikasi yang dicadangkan */
    public function tables(): array
    {
        $tables = collect(Schema::getTables())
            ->filter(fn ($t) => in_array($t['schema'] ?? null, [null, 'public', 'main'], true))
            ->pluck('name')
            ->reject(fn ($n) => in_array($n, self::EXCLUDED, true) || str_starts_with($n, 'sqlite_'))
            ->values()->all();

        return $this->sortByDependencies($tables);
    }

    /** Buat backup baru. Mengembalikan nama file. */
    public function create(string $suffix = ''): string
    {
        @set_time_limit(0);
        $suffix = $suffix !== '' ? '-'.Str::slug($suffix) : '';
        $name = 'syahara-backup-'.now()->utc()->format('Ymd-His').$suffix.'.zip';
        $target = $this->directory().DIRECTORY_SEPARATOR.$name;
        $tmpZip = $target.'.part';
        $tmpDir = storage_path('app/private/backup-tmp-'.Str::random(8));
        File::ensureDirectoryExists($tmpDir, 0700);

        try {
            $zip = new ZipArchive;
            if ($zip->open($tmpZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Tidak bisa membuat file zip.');
            }

            $counts = [];
            foreach ($this->tables() as $table) {
                $file = $tmpDir.DIRECTORY_SEPARATOR.$table.'.jsonl';
                $counts[$table] = $this->exportTable($table, $file);
                $zip->addFile($file, 'db/'.$table.'.jsonl');
            }

            $fileCount = 0;
            $public = storage_path('app/public');
            if (is_dir($public)) {
                foreach (File::allFiles($public) as $f) {
                    $rel = str_replace(DIRECTORY_SEPARATOR, '/', $f->getRelativePathname());
                    if ($rel === '.gitignore') {
                        continue;
                    }
                    $zip->addFile($f->getPathname(), 'files/'.$rel);
                    $fileCount++;
                }
            }

            $zip->addFromString('manifest.json', json_encode([
                'app' => self::APP_ID,
                'format' => self::FORMAT,
                'created_at' => now()->utc()->toIso8601String(),
                'driver' => DB::getDriverName(),
                'migrations' => DB::table('migrations')->orderBy('migration')->pluck('migration')->all(),
                'tables' => $counts,
                'files' => $fileCount,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            if (! $zip->close()) {
                throw new RuntimeException('Gagal menyimpan file zip.');
            }
            rename($tmpZip, $target);
            @chmod($target, 0640);
        } finally {
            File::deleteDirectory($tmpDir);
            @unlink($tmpZip);
        }

        return $name;
    }

    private function exportTable(string $table, string $file): int
    {
        $fh = fopen($file, 'wb');
        $count = 0;
        $pk = $this->primaryColumns($table);
        // Satu kolom kunci: baca per 1.000 baris berdasarkan kunci (cepat untuk tabel besar).
        if (count($pk) === 1) {
            $rows = DB::table($table)->lazyById(1000, $pk[0]);
        } else {
            $query = DB::table($table);
            foreach ($pk as $col) {
                $query->orderBy($col);
            }
            $rows = $query->lazy(1000);
        }
        foreach ($rows as $row) {
            fwrite($fh, json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE)."\n");
            $count++;
        }
        fclose($fh);

        return $count;
    }

    /** @return list<string> */
    private function primaryColumns(string $table): array
    {
        foreach (Schema::getIndexes($table) as $index) {
            if ($index['primary']) {
                return $index['columns'];
            }
        }

        return [Schema::getColumnListing($table)[0]];
    }

    /** Baca & periksa manifest. Melempar error yang jelas bila backup tidak cocok. */
    public function inspect(string $path): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException('File bukan zip yang valid.');
        }
        try {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entry = (string) $zip->getNameIndex($i);
                if (! $this->safeEntry($entry)) {
                    throw new RuntimeException('Isi backup tidak dikenali: '.Str::limit($entry, 80));
                }
            }
            $manifest = json_decode((string) $zip->getFromName('manifest.json'), true);
        } finally {
            $zip->close();
        }

        if (! is_array($manifest) || ($manifest['app'] ?? null) !== self::APP_ID || ($manifest['format'] ?? null) !== self::FORMAT) {
            throw new RuntimeException('File ini bukan backup SYAHARA KREATOR.');
        }
        $current = DB::table('migrations')->pluck('migration')->all();
        $newer = array_diff($manifest['migrations'] ?? [], $current);
        if ($newer) {
            throw new RuntimeException('Backup dibuat oleh versi aplikasi yang lebih baru. Perbarui aplikasi dulu, lalu jalankan migrasi.');
        }

        return $manifest;
    }

    /** Hanya izinkan manifest.json, db/<tabel>.jsonl, dan files/<path aman>. Mencegah "zip slip". */
    private function safeEntry(string $entry): bool
    {
        if ($entry === 'manifest.json' || preg_match('#^db/[a-z0-9_]+\.jsonl$#', $entry)) {
            return true;
        }
        if (! str_starts_with($entry, 'files/') || str_contains($entry, '\\') || str_contains($entry, "\0")) {
            return false;
        }
        $rel = substr($entry, 6);
        if ($rel === '' || str_ends_with($entry, '/')) {
            return $rel === '' || ! in_array('..', explode('/', $rel), true);
        }

        return ! in_array('..', explode('/', $rel), true) && ! str_starts_with($rel, '/')
            && ! preg_match('/\.(php\d?|phtml|phar)$/i', $rel);
    }

    /** Pulihkan database (+ file media) dari backup. */
    public function restore(string $name): array
    {
        @set_time_limit(0);
        $path = $this->path($name);
        $manifest = $this->inspect($path);

        $current = $this->tables();
        $restoreTables = array_values(array_intersect($current, array_keys($manifest['tables'] ?? [])));
        $tmpDir = storage_path('app/private/restore-tmp-'.Str::random(8));
        File::ensureDirectoryExists($tmpDir, 0700);

        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::RDONLY);

        try {
            $driver = DB::getDriverName();
            if ($driver === 'sqlite') {
                DB::statement('PRAGMA foreign_keys = OFF');
            }

            DB::transaction(function () use ($zip, $tmpDir, $current, $restoreTables, $driver) {
                // 1) Kosongkan semua tabel aplikasi (termasuk tabel baru yang tidak ada di backup).
                if ($driver === 'pgsql') {
                    DB::statement('TRUNCATE TABLE '.implode(', ', array_map(fn ($t) => '"'.$t.'"', $current)));
                } else {
                    foreach (array_reverse($current) as $t) {
                        DB::table($t)->delete();
                    }
                }

                // 2) Isi ulang sesuai urutan ketergantungan (induk dulu).
                foreach ($restoreTables as $table) {
                    $file = $tmpDir.DIRECTORY_SEPARATOR.$table.'.jsonl';
                    if (! copy('zip://'.$zip->filename.'#db/'.$table.'.jsonl', $file)) {
                        continue;
                    }
                    $this->importTable($table, $file);
                    @unlink($file);
                }
            });

            if ($driver === 'sqlite') {
                DB::statement('PRAGMA foreign_keys = ON');
            }

            // 3) File media: ganti isi storage/app/public dengan isi backup.
            $public = storage_path('app/public');
            File::ensureDirectoryExists($public);
            foreach (File::directories($public) as $dir) {
                File::deleteDirectory($dir);
            }
            foreach (File::files($public) as $f) {
                if ($f->getFilename() !== '.gitignore') {
                    @unlink($f->getPathname());
                }
            }
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entry = (string) $zip->getNameIndex($i);
                if (! str_starts_with($entry, 'files/') || str_ends_with($entry, '/') || ! $this->safeEntry($entry)) {
                    continue;
                }
                $dest = $public.DIRECTORY_SEPARATOR.substr($entry, 6);
                File::ensureDirectoryExists(dirname($dest));
                copy('zip://'.$zip->filename.'#'.$entry, $dest);
            }
        } finally {
            $zip->close();
            File::deleteDirectory($tmpDir);
        }

        Cache::flush();

        return $manifest;
    }

    private function importTable(string $table, string $file): void
    {
        $columns = array_flip(Schema::getColumnListing($table));
        // Kolom yang menunjuk ke tabel yang sama (mis. kategori induk) diisi belakangan.
        $selfRefs = collect(Schema::getForeignKeys($table))
            ->filter(fn ($fk) => $fk['foreign_table'] === $table && count($fk['columns']) === 1)
            ->map(fn ($fk) => $fk['columns'][0])->values()->all();
        $pk = $this->primaryColumns($table);
        $deferred = [];
        $batch = [];

        $fh = fopen($file, 'rb');
        while (($line = fgets($fh)) !== false) {
            $row = json_decode($line, true);
            if (! is_array($row)) {
                continue;
            }
            $row = array_intersect_key($row, $columns);
            foreach ($selfRefs as $col) {
                if (($row[$col] ?? null) !== null && count($pk) === 1) {
                    $deferred[] = [$row[$pk[0]], $col, $row[$col]];
                    $row[$col] = null;
                }
            }
            $batch[] = $row;
            if (count($batch) >= 500) {
                DB::table($table)->insert($batch);
                $batch = [];
            }
        }
        fclose($fh);
        if ($batch) {
            DB::table($table)->insert($batch);
        }
        foreach ($deferred as [$id, $col, $value]) {
            DB::table($table)->where($pk[0], $id)->update([$col => $value]);
        }
    }

    /** Urutkan tabel: tabel induk (yang dirujuk foreign key) lebih dulu. */
    private function sortByDependencies(array $tables): array
    {
        $deps = [];
        foreach ($tables as $t) {
            $deps[$t] = collect(Schema::getForeignKeys($t))->pluck('foreign_table')
                ->filter(fn ($f) => $f !== $t && in_array($f, $tables, true))->unique()->values()->all();
        }
        $sorted = [];
        $visiting = [];
        $visit = function (string $t) use (&$visit, &$sorted, &$visiting, $deps) {
            if (in_array($t, $sorted, true) || isset($visiting[$t])) {
                return;
            }
            $visiting[$t] = true;
            foreach ($deps[$t] as $d) {
                $visit($d);
            }
            $sorted[] = $t;
        };
        sort($tables);
        foreach ($tables as $t) {
            $visit($t);
        }

        return $sorted;
    }

    public function delete(string $name): void
    {
        @unlink($this->path($name));
    }

    /** Hapus backup otomatis lama, sisakan $keep terbaru. */
    public function prune(int $keep): int
    {
        $old = $this->list()->where('auto', true)->slice(max(1, $keep));
        $old->each(fn ($b) => @unlink($this->directory().DIRECTORY_SEPARATOR.$b['name']));

        return $old->count();
    }
}
