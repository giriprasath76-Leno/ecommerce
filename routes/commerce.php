<?php

use App\Http\Controllers\Commerce\CartController;
use App\Http\Controllers\Commerce\CheckoutController;
use App\Http\Controllers\Commerce\CustomerAccountController;
use App\Http\Middleware\RequireCurrentSession;
use Illuminate\Support\Facades\Route;

// Public / guest + authenticated cart & checkout web routes
Route::get('/cart', [CartController::class, 'show'])->name('cart.show');
Route::post('/cart/items', [CartController::class, 'addItem'])->middleware('throttle:60,1')->name('cart.items.add');
Route::patch('/cart/items/{item}', [CartController::class, 'updateItem'])->middleware('throttle:60,1')->name('cart.items.update');
Route::delete('/cart/items/{item}', [CartController::class, 'removeItem'])->middleware('throttle:60,1')->name('cart.items.remove');

Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
Route::post('/checkout/quotes', [CheckoutController::class, 'createQuote'])->middleware('throttle:30,1')->name('checkout.quotes.create');
Route::post('/checkout', [CheckoutController::class, 'placeOrder'])->middleware('throttle:20,1')->name('checkout.place');

Route::get('/orders/{orderNumber}', [CheckoutController::class, 'showOrder'])->name('orders.show');
Route::get('/orders/{orderNumber}/payment-return', [CheckoutController::class, 'paymentReturn'])->name('orders.payment-return');
Route::post('/orders/{orderNumber}/cancel', [CheckoutController::class, 'cancelOrder'])->middleware('throttle:20,1')->name('orders.cancel');
Route::post('/orders/{orderNumber}/payment-attempts', [CheckoutController::class, 'createPaymentAttempt'])->middleware('throttle:20,1')->name('orders.payment-attempts.create');

Route::get('/payments/sandbox/{attempt}', [CheckoutController::class, 'showSandboxGateway'])->name('payments.sandbox.show');
Route::post('/payments/sandbox/{attempt}/simulate', [CheckoutController::class, 'simulateSandboxEvent'])->middleware('throttle:20,1')->name('payments.sandbox.simulate');

// Authenticated customer account, addresses, consents, wishlist
Route::middleware(['auth', RequireCurrentSession::class, 'verified'])->group(function (): void {
    Route::get('/account', [CustomerAccountController::class, 'show'])->name('account');
    Route::post('/account/addresses', [CustomerAccountController::class, 'storeAddress'])->name('account.addresses.store');
    Route::patch('/account/addresses/{address}', [CustomerAccountController::class, 'updateAddress'])->name('account.addresses.update');
    Route::delete('/account/addresses/{address}', [CustomerAccountController::class, 'deleteAddress'])->name('account.addresses.delete');
    Route::post('/account/consents', [CustomerAccountController::class, 'recordConsent'])->name('account.consents.store');
    Route::post('/wishlist', [CustomerAccountController::class, 'addToWishlist'])->name('wishlist.add');
    Route::delete('/wishlist/{variant}', [CustomerAccountController::class, 'removeFromWishlist'])->name('wishlist.remove');
});

// First-party JSON API routes (session + CSRF protected)
Route::prefix('/api/v1')->middleware('throttle:60,1')->group(function (): void {
    Route::get('/cart', [CartController::class, 'apiShow']);
    Route::post('/cart/items', [CartController::class, 'addItem']);
    Route::patch('/cart/items/{item}', [CartController::class, 'updateItem']);
    Route::delete('/cart/items/{item}', [CartController::class, 'removeItem']);
    Route::post('/shipping/options', [CartController::class, 'shippingOptions']);
    Route::post('/quotes', [CheckoutController::class, 'createQuote']);
    Route::post('/checkout', [CheckoutController::class, 'placeOrder']);
    Route::get('/orders/{orderNumber}', [CheckoutController::class, 'showOrder']);
    Route::post('/orders/{orderNumber}/cancel', [CheckoutController::class, 'cancelOrder']);
    Route::post('/orders/{orderNumber}/payment-attempts', [CheckoutController::class, 'createPaymentAttempt']);

    Route::middleware(['auth', RequireCurrentSession::class, 'verified'])->group(function (): void {
        Route::get('/account/addresses', [CustomerAccountController::class, 'addresses']);
        Route::post('/account/addresses', [CustomerAccountController::class, 'storeAddress']);
        Route::patch('/account/addresses/{address}', [CustomerAccountController::class, 'updateAddress']);
        Route::delete('/account/addresses/{address}', [CustomerAccountController::class, 'deleteAddress']);
        Route::get('/account/consents', [CustomerAccountController::class, 'consents']);
        Route::post('/account/consents', [CustomerAccountController::class, 'recordConsent']);
        Route::get('/wishlist', [CustomerAccountController::class, 'wishlist']);
        Route::post('/wishlist', [CustomerAccountController::class, 'addToWishlist']);
        Route::delete('/wishlist/{variant}', [CustomerAccountController::class, 'removeFromWishlist']);
        Route::get('/orders', [CheckoutController::class, 'listOrders']);
    });
});
