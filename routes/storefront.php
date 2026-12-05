<?php

use App\Http\Controllers\StorefrontController;
use App\Http\Middleware\RequireCurrentSession;
use App\Http\Middleware\RequireStaffMfa;
use Illuminate\Support\Facades\Route;

Route::get('/', [StorefrontController::class, 'home'])->name('home');
Route::get('/collections', [StorefrontController::class, 'collections'])->name('collections.index');
Route::get('/collections/{category}', [StorefrontController::class, 'collections'])->name('collections.show');
Route::get('/edits/{collection}', [StorefrontController::class, 'edit'])->name('edits.show');
Route::get('/pieces/{slug}', [StorefrontController::class, 'piece'])->name('pieces.show');
Route::get('/sitemap.xml', [StorefrontController::class, 'sitemap'])->name('storefront.sitemap');
Route::get('/robots.txt', [StorefrontController::class, 'robots'])->name('storefront.robots');
Route::get('/admin/storefront/preview', [StorefrontController::class, 'preview'])
    ->middleware(['auth', RequireCurrentSession::class, RequireStaffMfa::class])
    ->name('admin.storefront.preview');
