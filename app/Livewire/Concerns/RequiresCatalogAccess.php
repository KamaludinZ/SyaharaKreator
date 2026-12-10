<?php

namespace App\Livewire\Concerns;

use Illuminate\Support\Facades\Gate;

/**
 * Memeriksa hak akses pada SETIAP request Livewire (render pertama maupun
 * setiap klik/aksi), bukan hanya saat halaman dibuka. Akun yang dinonaktifkan
 * atau diturunkan rolenya langsung ditolak di aksi berikutnya.
 */
trait RequiresCatalogAccess
{
    public function bootRequiresCatalogAccess(): void
    {
        Gate::authorize('manage-catalog');
    }
}
