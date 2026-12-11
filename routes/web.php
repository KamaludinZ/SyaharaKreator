<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Public\AffiliateRedirectController;
use App\Http\Controllers\Public\ArticleController;
use App\Http\Controllers\Public\CategoryController;
use App\Http\Controllers\Public\CompareController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\ProductController;
use App\Http\Controllers\Public\SeoController;
use Illuminate\Support\Facades\Route;

// --- Website publik (Syahara Public) ---
Route::get('/', HomeController::class)->name('home');
Route::get('/kategori/{slug}', [CategoryController::class, 'show'])->name('category.show');
Route::get('/produk/{slug}', [ProductController::class, 'show'])->name('product.show');
Route::get('/bandingkan', CompareController::class)->name('compare');
Route::get('/artikel', [ArticleController::class, 'index'])->name('article.index');
Route::get('/artikel/{slug}', [ArticleController::class, 'show'])->name('article.show');
Route::get('/go/{link}', AffiliateRedirectController::class)->middleware('throttle:60,1')->name('affiliate.go');

Route::view('/tentang', 'public.pages.about')->name('about');
Route::view('/kontak', 'public.pages.contact')->name('contact');
Route::view('/kebijakan-privasi', 'public.pages.privacy')->name('privacy');
Route::view('/disclaimer', 'public.pages.disclaimer')->name('disclaimer');
Route::view('/ketentuan', 'public.pages.terms')->name('terms');

Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');
Route::get('/ads.txt', [SeoController::class, 'adsTxt'])->name('ads-txt');

// --- Login ---
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:10,1');
    Route::get('/login/captcha', [LoginController::class, 'captcha'])->middleware('throttle:30,1')->name('login.captcha');
});
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

require __DIR__.'/studio.php';
