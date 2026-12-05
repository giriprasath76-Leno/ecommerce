<?php

use App\Http\Controllers\Auth\AccountController;
use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\Auth\StaffMfaController;
use App\Http\Middleware\RequireCurrentSession;
use App\Http\Middleware\RequireStaffMfa;
use Illuminate\Support\Facades\Route;

require __DIR__.'/storefront.php';
require __DIR__.'/catalogue-admin.php';
require __DIR__.'/commerce.php';
require __DIR__.'/operations.php';

Route::get('/login', [SessionController::class, 'showCustomer'])->name('login');
Route::post('/login', [SessionController::class, 'loginCustomer'])->middleware('throttle:15,1')->name('login.store');
Route::get('/admin/login', [SessionController::class, 'showStaff'])->name('admin.login');
Route::post('/admin/login', [SessionController::class, 'beginStaffLogin'])->middleware('throttle:15,1')->name('admin.login.store');
Route::get('/admin/mfa', [StaffMfaController::class, 'show'])->middleware('throttle:30,1')->name('admin.mfa');
Route::post('/admin/mfa', [StaffMfaController::class, 'verify'])->middleware('throttle:15,1')->name('admin.mfa.store');

Route::middleware('guest')->group(function () {
    Route::view('/register', 'auth.register')->name('register');
    Route::post('/register', [AccountController::class, 'register'])->middleware('throttle:5,1')->name('register.store');
    Route::view('/forgot-password', 'auth.forgot-password')->name('password.request');
    Route::post('/forgot-password', [AccountController::class, 'requestPasswordReset'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [AccountController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [AccountController::class, 'resetPassword'])->middleware('throttle:5,1')->name('password.update');
});

Route::post('/logout', [SessionController::class, 'logout'])->name('logout');

Route::middleware(['auth', RequireCurrentSession::class])->group(function () {
    Route::view('/verify-email', 'auth.verify-email')->name('verification.notice');
    Route::get('/verify-email/{id}/{hash}', [AccountController::class, 'verifyEmail'])
        ->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/verification-notification', [AccountController::class, 'resendVerification'])
        ->middleware('throttle:6,1')->name('verification.send');

    Route::view('/admin', 'admin.index')->middleware(RequireStaffMfa::class)->name('admin');
});
