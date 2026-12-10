<?php

use App\Livewire\Studio;
use Illuminate\Support\Facades\Route;

// --- Creator Studio (dashboard privat) ---
Route::prefix('studio')->name('studio.')->middleware(['auth', 'active'])->group(function () {
    Route::livewire('/', Studio\Dashboard::class)->name('dashboard');

    Route::middleware('can:manage-catalog')->group(function () {
        Route::livewire('/kategori', Studio\Categories::class)->name('categories');
        Route::livewire('/brand', Studio\Brands::class)->name('brands');
        Route::livewire('/produk', Studio\Products\Index::class)->name('products.index');
        Route::livewire('/produk/baru', Studio\Products\Form::class)->name('products.create');
        Route::livewire('/produk/{product}/edit', Studio\Products\Form::class)->name('products.edit');
        Route::livewire('/program-affiliate', Studio\AffiliatePrograms::class)->name('programs');
    });
});
