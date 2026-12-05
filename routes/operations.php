<?php

use App\Http\Controllers\Operations\AdminOperationsController;
use App\Http\Controllers\Operations\CustomerOperationsController;
use App\Http\Middleware\RequireCurrentSession;
use App\Http\Middleware\RequireStaffMfa;
use Illuminate\Support\Facades\Route;

// Public CMS pages & customer support / invoice / return endpoints
Route::get('/pages/{slug}', [CustomerOperationsController::class, 'showCmsPage'])
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->name('cms.show');
Route::get('/support', [CustomerOperationsController::class, 'showSupport'])->name('support.show');
Route::post('/support', [CustomerOperationsController::class, 'submitSupport'])->middleware('throttle:15,1')->name('support.submit');
Route::get('/orders/{orderNumber}/invoice', [CustomerOperationsController::class, 'downloadInvoice'])->name('orders.invoice');

Route::prefix('/api/v1')->middleware('throttle:60,1')->group(function (): void {
    Route::post('/support/tickets', [CustomerOperationsController::class, 'submitSupport']);
    Route::post('/orders/{orderNumber}/returns', [CustomerOperationsController::class, 'submitReturn']);
});

// Staff operations portal & RBAC/MFA-protected API
Route::middleware(['auth', RequireCurrentSession::class, RequireStaffMfa::class])->group(function (): void {
    Route::get('/admin/operations', [AdminOperationsController::class, 'dashboard'])->name('admin.operations');
    Route::get('/admin/operations/invoices/{invoice}', [AdminOperationsController::class, 'downloadInvoice'])->name('admin.operations.invoice');
    Route::get('/admin/operations/reports/orders.csv', [AdminOperationsController::class, 'exportOrdersCsv'])->name('admin.operations.export');

    Route::prefix('/api/v1/admin/operations')->middleware('throttle:120,1')->group(function (): void {
        Route::get('/orders', [AdminOperationsController::class, 'orders']);
        Route::post('/orders/{order}/transitions', [AdminOperationsController::class, 'transitionOrder']);
        Route::post('/orders/{order}/pack', [AdminOperationsController::class, 'packOrder']);
        Route::post('/shipments/{shipment}/approve', [AdminOperationsController::class, 'approveDispatch']);
        Route::post('/shipments/{shipment}/dispatch', [AdminOperationsController::class, 'dispatchShipment']);
        Route::post('/shipments/{shipment}/deliver', [AdminOperationsController::class, 'deliverShipment']);
        Route::post('/orders/{order}/invoice', [AdminOperationsController::class, 'issueInvoice']);

        Route::get('/returns', [AdminOperationsController::class, 'returns']);
        Route::post('/returns/{returnRequest}/review', [AdminOperationsController::class, 'reviewReturn']);
        Route::post('/returns/{returnRequest}/receive', [AdminOperationsController::class, 'receiveReturn']);
        Route::post('/return-items/{returnItem}/inspect', [AdminOperationsController::class, 'inspectReturnItem']);
        Route::post('/orders/{order}/refunds', [AdminOperationsController::class, 'initiateRefund']);

        Route::get('/cms/pages', [AdminOperationsController::class, 'cmsPages']);
        Route::post('/cms/drafts', [AdminOperationsController::class, 'saveCmsDraft']);
        Route::post('/cms/pages/{page}/publish/{version}', [AdminOperationsController::class, 'publishCmsVersion']);
        Route::post('/cms/pages/{page}/rollback/{version}', [AdminOperationsController::class, 'rollbackCmsVersion']);

        Route::get('/promotions', [AdminOperationsController::class, 'promotions']);
        Route::post('/promotions', [AdminOperationsController::class, 'savePromotion']);
        Route::patch('/promotions/{coupon}', [AdminOperationsController::class, 'savePromotion']);

        Route::get('/reports/summary', [AdminOperationsController::class, 'reportSummary']);
        Route::get('/reports/orders.csv', [AdminOperationsController::class, 'exportOrdersCsv']);

        Route::get('/support', [AdminOperationsController::class, 'supportTickets']);
        Route::patch('/support/{ticket}', [AdminOperationsController::class, 'updateSupportTicket']);

        Route::get('/notifications', [AdminOperationsController::class, 'notifications']);
        Route::post('/notifications/{notification}/retry', [AdminOperationsController::class, 'retryNotification']);

        Route::get('/audit', [AdminOperationsController::class, 'auditLogs']);
    });
});
