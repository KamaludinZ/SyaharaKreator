<?php

namespace App\Providers;

use App\Http\Middleware\EnsureActiveUser;
use App\Models\Article;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Pagination\Paginator;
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

        // Jalankan juga pada setiap aksi Livewire, bukan hanya saat halaman dibuka.
        Livewire::addPersistentMiddleware([EnsureActiveUser::class]);

        // Hak akses diperiksa di server, bukan hanya disembunyikan di tampilan.
        Gate::define('manage-catalog', fn (User $user) => $user->isActive() && $user->role->canManageCatalog());
        // Semua anggota tim (termasuk editor) boleh menulis artikel & mengunggah media.
        Gate::define('manage-content', fn (User $user) => $user->isActive());
        // Menerbitkan = persetujuan manusia; hanya owner/admin.
        Gate::define('publish-articles', fn (User $user) => $user->isActive() && $user->role->canManageCatalog());

        Relation::morphMap([
            'article' => Article::class,
            'product' => Product::class,
        ]);
    }
}
