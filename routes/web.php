<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\TwoFactorController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Dapur Rasa (Website Pemesanan Makanan)
|--------------------------------------------------------------------------
*/

// Sisi Pelanggan (Customer)
Route::get('/', [CustomerController::class, 'index'])->name('home');
Route::get('/pesanan-khusus', [CustomerController::class, 'specialOrderForm'])->name('special-order.form');
Route::post('/pesanan-khusus', [CustomerController::class, 'storeSpecialOrder'])->name('special-order.store');
Route::post('/order', [CustomerController::class, 'storeOrder'])->name('order.store');
Route::get('/tracking', [CustomerController::class, 'tracking'])->name('tracking');

// Autentikasi Pengguna (Login, Register & Logout)
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Halaman Khusus Pengguna Login (Pesanan Saya)
Route::middleware('auth')->group(function () {
    Route::get('/pesanan-saya', [AuthController::class, 'myOrders'])->name('my-orders');

    // Pengaturan keamanan dan autentikasi dua faktor (TOTP).
    Route::get('/account/security', [TwoFactorController::class, 'settings'])->name('two-factor.settings');
    Route::post('/account/security/setup', [TwoFactorController::class, 'startSetup'])
        ->middleware('throttle:5,1')
        ->name('two-factor.setup');
    Route::post('/account/security/confirm', [TwoFactorController::class, 'confirmSetup'])
        ->middleware('throttle:5,1')
        ->name('two-factor.confirm');
    Route::get('/two-factor/challenge', [TwoFactorController::class, 'challenge'])->name('two-factor.challenge');
    Route::post('/two-factor/challenge', [TwoFactorController::class, 'verify'])
        ->middleware('throttle:5,1')
        ->name('two-factor.verify');
    Route::delete('/account/security/two-factor', [TwoFactorController::class, 'disable'])
        ->middleware('throttle:5,1')
        ->name('two-factor.disable');
});

// Panel Admin dikelola sepenuhnya oleh Filament di URL: /admin
