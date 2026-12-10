<?php

namespace App\Livewire\Concerns;

use Illuminate\Support\Facades\Gate;

/** Sama seperti RequiresCatalogAccess, untuk modul konten (artikel & media). */
trait RequiresContentAccess
{
    public function bootRequiresContentAccess(): void
    {
        Gate::authorize('manage-content');
    }
}
