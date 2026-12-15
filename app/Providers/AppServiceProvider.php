<?php

namespace App\Providers;

use App\Enums\UserRole;
use App\Http\Middleware\EnsureActiveUser;
use App\Models\Article;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        Paginator::useTailwind();

        // Health check /up (dipakai Docker & Coolify) juga memastikan database bisa dihubungi.
        // Jika gagal, /up membalas 500 sehingga container ditandai tidak sehat.
        Event::listen(DiagnosingHealth::class, fn () => DB::select('select 1'));

        // Jalankan juga pada setiap aksi Livewire, bukan hanya saat halaman dibuka.
        Livewire::addPersistentMiddleware([EnsureActiveUser::class]);

        // Hak akses diperiksa di server, bukan hanya disembunyikan di tampilan.
        Gate::define('manage-catalog', fn (User $user) => $user->isActive() && $user->role->canManageCatalog());
        // Semua anggota tim (termasuk editor) boleh menulis artikel & mengunggah media.
        Gate::define('manage-content', fn (User $user) => $user->isActive());
        // Menerbitkan = persetujuan manusia; hanya owner/admin.
        Gate::define('publish-articles', fn (User $user) => $user->isActive() && $user->role->canManageCatalog());
        // Pengaturan situs & analytics: owner/admin. Kelola akun tim: hanya owner.
        Gate::define('manage-settings', fn (User $user) => $user->isActive() && $user->role->canManageCatalog());
        Gate::define('manage-users', fn (User $user) => $user->isActive() && $user->role === UserRole::Owner);

        Relation::morphMap([
            'article' => Article::class,
            'product' => Product::class,
        ]);
    }
}
