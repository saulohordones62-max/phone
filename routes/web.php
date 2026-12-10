<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\DocController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->name('login.store');
    Route::get('register', [AuthController::class, 'showRegistrationForm'])->name('register');
    Route::post('register', [AuthController::class, 'register'])->name('register.store');
});

Route::middleware(['auth', EnsureUserIsActive::class])->group(function () {
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/{current_team?}/dashboard', DashboardController::class)->name('dashboard');
    Route::redirect('/', '/orders')->name('home');
    foreach (['clients' => ClientController::class, 'devices' => DeviceController::class, 'orders' => OrderController::class, 'products' => ProductController::class, 'finance' => FinanceController::class, 'docs' => DocController::class, 'users' => UserController::class] as $uri => $c) {
        Route::resource($uri, $c)->except('show');
    }
});

require __DIR__.'/settings.php';
