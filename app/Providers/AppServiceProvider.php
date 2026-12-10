<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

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

        // Hak akses diperiksa di server, bukan hanya disembunyikan di tampilan.
        Gate::define('manage-catalog', fn (User $user) => $user->isActive() && $user->role->canManageCatalog());
    }
}
