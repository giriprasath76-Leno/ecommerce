<?php

use App\Http\Controllers\CatalogueAdminController;
use App\Http\Controllers\CatalogueFilesController;
use App\Http\Middleware\RequireCurrentSession;
use App\Http\Middleware\RequireStaffMfa;
use Illuminate\Support\Facades\Route;

Route::get('/catalogue-media/{file}', [CatalogueFilesController::class, 'image'])
    ->where('file', '[a-f0-9-]{36}(?:-small)?\.jpg');

Route::middleware(['auth', RequireCurrentSession::class, RequireStaffMfa::class])->group(function (): void {
    Route::view('/admin/catalogue', 'admin.catalogue')->name('admin.catalogue');
    Route::get('/admin/catalogue/certificates/{certificate}', [CatalogueFilesController::class, 'certificate'])
        ->name('admin.catalogue.certificate');
    Route::prefix('/api/v1/admin/catalogue')->middleware('throttle:120,1')->group(function (): void {
        Route::get('/', [CatalogueAdminController::class, 'modules']);
        Route::get('/{module}', [CatalogueAdminController::class, 'index'])->where('module', '[a-z-]+');
        Route::post('/{module}', [CatalogueAdminController::class, 'write'])->where('module', '[a-z-]+');
        Route::patch('/{module}/{id}', [CatalogueAdminController::class, 'write'])
            ->where('module', '[a-z-]+')->whereNumber('id');
    });
});
