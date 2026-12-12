<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DashboardSearchController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\DocController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PasswordRecoveryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\RememberedAccountController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->name('login.store');
    Route::get('register', [AuthController::class, 'showRegistrationForm'])->name('register');
    Route::post('register', [AuthController::class, 'register'])->name('register.store');
    Route::get('recover-account', [AuthController::class, 'showRecoveryForm'])->name('recovery.create');
    Route::post('recover-account', [AuthController::class, 'recoverAccount'])->name('recovery.store');
    Route::get('forgot-password', [PasswordRecoveryController::class, 'requestForm'])->name('password.request');
    Route::post('forgot-password', [PasswordRecoveryController::class, 'sendCode'])->middleware('throttle:10,1')->name('password.email');
    Route::get('verify-password-code', [PasswordRecoveryController::class, 'verificationForm'])->name('password.code');
    Route::post('verify-password-code', [PasswordRecoveryController::class, 'verifyCode'])->middleware('throttle:20,1')->name('password.code.verify');
    Route::post('forgot-password/resend', [PasswordRecoveryController::class, 'resendCode'])->middleware('throttle:10,1')->name('password.code.resend');
    Route::get('reset-password', [PasswordRecoveryController::class, 'resetForm'])->name('password.reset');
    Route::post('reset-password', [PasswordRecoveryController::class, 'resetPassword'])->name('password.update');
});

Route::get('remembered-accounts', [RememberedAccountController::class, 'index'])
    ->middleware('throttle:30,1')
    ->name('remembered-accounts.index');

Route::middleware(['auth', EnsureUserIsActive::class])->group(function () {
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('dashboard/search', DashboardSearchController::class)->middleware('throttle:60,1')->name('dashboard.search');
    Route::patch('dashboard/preferences', [DashboardController::class, 'updatePreferences'])->name('dashboard.preferences.update');
    Route::get('/{current_team?}/dashboard', DashboardController::class)->name('dashboard');
    Route::redirect('/', '/orders')->name('home');
    Route::get('clients/cep', [ClientController::class, 'lookupAddressByCep'])
        ->middleware('throttle:30,1')
        ->name('clients.cep.lookup');
    foreach (['clients' => ClientController::class, 'devices' => DeviceController::class, 'orders' => OrderController::class, 'products' => ProductController::class, 'finance' => FinanceController::class, 'docs' => DocController::class, 'users' => UserController::class] as $uri => $c) {
        Route::resource($uri, $c)->except('show');
    }
    Route::get('products/{id}/stock', [ProductController::class, 'stockForm'])->whereNumber('id')->name('products.stock');
    Route::post('products/{id}/stock', [ProductController::class, 'moveStock'])->whereNumber('id')->name('products.stock.store');
    Route::get('orders/{id}/print', [OrderController::class, 'print'])->whereNumber('id')->name('orders.print');
    Route::patch('orders/{id}/status', [OrderController::class, 'updateStatus'])->whereNumber('id')->name('orders.status.update');
    Route::get('users/{id}/activity', [UserController::class, 'activity'])->name('users.activity');
    Route::get('orders/{id}', [OrderController::class, 'show'])->whereNumber('id')->name('orders.show');
});

require __DIR__.'/settings.php';
