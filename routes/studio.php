<?php

use App\Http\Controllers\Studio\BackupFileController;
use App\Livewire\Studio;
use Illuminate\Support\Facades\Route;

// --- Creator Studio (dashboard privat) ---
Route::prefix('studio')->name('studio.')->middleware(['auth', 'active'])->group(function () {
    Route::livewire('/', Studio\Dashboard::class)->name('dashboard');

    Route::middleware('can:manage-content')->group(function () {
        Route::livewire('/artikel', Studio\Articles\Index::class)->name('articles.index');
        Route::livewire('/artikel/baru', Studio\Articles\Form::class)->name('articles.create');
        Route::livewire('/artikel/{article}/edit', Studio\Articles\Form::class)->name('articles.edit');
        Route::livewire('/media', Studio\MediaLibrary::class)->name('media');
        Route::livewire('/ai', Studio\AiCreator::class)->name('ai');
        Route::livewire('/riset', Studio\Research::class)->name('research');
        Route::livewire('/kalender', Studio\ContentCalendar::class)->name('calendar');
    });

    Route::middleware('can:manage-catalog')->group(function () {
        Route::livewire('/kategori', Studio\Categories::class)->name('categories');
        Route::livewire('/brand', Studio\Brands::class)->name('brands');
        Route::livewire('/produk', Studio\Products\Index::class)->name('products.index');
        Route::livewire('/produk/baru', Studio\Products\Form::class)->name('products.create');
        Route::livewire('/produk/{product}/edit', Studio\Products\Form::class)->name('products.edit');
        Route::livewire('/program-affiliate', Studio\AffiliatePrograms::class)->name('programs');
        Route::livewire('/affiliate', Studio\AffiliateManager::class)->name('affiliate');
        Route::livewire('/peluang', Studio\Opportunities::class)->name('opportunities');
    });

    Route::middleware('can:manage-settings')->group(function () {
        Route::livewire('/analytics', Studio\Analytics::class)->name('analytics');
        Route::livewire('/pengaturan', Studio\Settings::class)->name('settings');
        Route::livewire('/monitoring', Studio\SystemMonitor::class)->name('monitoring');
    });

    Route::middleware('can:manage-users')->group(function () {
        Route::livewire('/pengguna', Studio\Users::class)->name('users');
        Route::livewire('/backup', Studio\Backups::class)->name('backups');
        Route::get('/backup/{name}/unduh', [BackupFileController::class, 'download'])
            ->where('name', 'syahara-backup-[0-9a-z-]+\.zip')->name('backups.download');
        Route::post('/backup/unggah', [BackupFileController::class, 'upload'])->middleware('throttle:5,1')->name('backups.upload');
    });
});
