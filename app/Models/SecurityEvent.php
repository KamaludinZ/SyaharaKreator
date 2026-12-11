<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Throwable;

/** Kejadian keamanan. Disimpan 90 hari lalu dihapus otomatis (model:prune). */
class SecurityEvent extends Model
{
    use HasUlids, MassPrunable;

    public const UPDATED_AT = null;

    public const LOGIN_FAILED = 'login_failed';

    public const LOGIN_SUCCESS = 'login_success';

    public const CAPTCHA_FAILED = 'captcha_failed';

    public const LOCKED_OUT = 'locked_out';

    public const ACCESS_DENIED = 'access_denied';

    public const BACKUP_CREATED = 'backup_created';

    public const BACKUP_RESTORED = 'backup_restored';

    public const BACKUP_DOWNLOADED = 'backup_downloaded';

    public const BACKUP_DELETED = 'backup_deleted';

    public const LABELS = [
        self::LOGIN_FAILED => 'Login gagal',
        self::LOGIN_SUCCESS => 'Login berhasil',
        self::CAPTCHA_FAILED => 'Captcha salah',
        self::LOCKED_OUT => 'Terkunci (terlalu banyak percobaan)',
        self::ACCESS_DENIED => 'Akses ditolak (403)',
        self::BACKUP_CREATED => 'Backup dibuat',
        self::BACKUP_RESTORED => 'Backup dipulihkan',
        self::BACKUP_DOWNLOADED => 'Backup diunduh',
        self::BACKUP_DELETED => 'Backup dihapus',
    ];

    protected $fillable = ['type', 'user_id', 'email', 'ip', 'user_agent', 'path'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    /** Catat kejadian. Tidak pernah membuat halaman gagal bila database bermasalah. */
    public static function record(string $type, ?Request $request = null, ?string $email = null, ?string $userId = null): void
    {
        $request ??= request();
        try {
            static::create([
                'type' => $type,
                'user_id' => $userId ?? $request->user()?->getKey(),
                'email' => $email !== null ? Str::limit(Str::lower(trim($email)), 190, '') : null,
                'ip' => $request->ip(),
                'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
                'path' => Str::limit('/'.ltrim($request->path(), '/'), 250, ''),
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }

    public function label(): string
    {
        return self::LABELS[$this->type] ?? $this->type;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subDays(90));
    }
}
