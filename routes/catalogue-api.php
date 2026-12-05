<?php

use App\Http\Controllers\PublicCatalogueController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('throttle:120,1')->group(function (): void {
    Route::get('/products', [PublicCatalogueController::class, 'index']);
    Route::get('/products/{slug}', [PublicCatalogueController::class, 'show']);
    Route::get('/products/{slug}/variants', [PublicCatalogueController::class, 'variants']);
    Route::get('/products/{slug}/availability', [PublicCatalogueController::class, 'availability']);
    Route::get('/categories', [PublicCatalogueController::class, 'categories']);
    Route::get('/collections', [PublicCatalogueController::class, 'collections']);
});
