<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\BusController;
use App\Http\Controllers\Admin\BusMemberController;
use App\Http\Controllers\Admin\BusStandardController;
use App\Http\Controllers\Admin\BusVisibilityController;
use App\Http\Controllers\Admin\UserAdminController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\Settings\AccountController;
use App\Http\Controllers\Settings\ShowSecuritySettingsController;
use App\Http\Controllers\Settings\TokenController;
use App\Http\Controllers\SetupController;
use App\Http\Controllers\ShowBusController;
use App\Http\Controllers\StyleGuideController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::middleware(['guest', 'setup-open'])->group(function (): void {
    Route::get('/setup', [SetupController::class, 'show'])->name('setup.show');
    Route::post('/setup', [SetupController::class, 'store'])->middleware('throttle:5,1')->name('setup.store');
});

Route::middleware(['guest', 'registration-open'])->group(function (): void {
    Route::get('/register', [RegisterController::class, 'show'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:5,1')->name('register.store');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // The style guide is for building the site: not in production, and the Docker image leaves its files out.
    if (! app()->isProduction()) {
        Route::get('/styleguide', StyleGuideController::class)->name('styleguide');
    }

    Route::get('/buses/{bus}', ShowBusController::class)->name('buses.show');
    Route::get('/settings/account', [AccountController::class, 'show'])->name('account.show');
    Route::delete('/settings/account', [AccountController::class, 'destroy'])->name('account.destroy');
    Route::delete('/settings/sessions', [AccountController::class, 'logOutOtherSessions'])->name('sessions.destroy');
    Route::get('/settings/security', ShowSecuritySettingsController::class)->name('security.show');

    Route::middleware('strong-auth')->group(function (): void {
        Route::get('/settings/tokens', [TokenController::class, 'index'])->name('tokens.index');
        Route::post('/settings/tokens', [TokenController::class, 'store'])->middleware('password.confirm')->name('tokens.store');
        Route::delete('/settings/tokens/{token}', [TokenController::class, 'destroy'])->whereNumber('token')->name('tokens.destroy');
    });

    Route::middleware(['can:admin', 'strong-auth'])->prefix('admin')->name('admin.')->group(function (): void {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}/admin', [UserAdminController::class, 'update'])->whereNumber('user')->name('users.admin.update');
        Route::delete('/users/{user}/admin', [UserAdminController::class, 'destroy'])->whereNumber('user')->name('users.admin.destroy');
        Route::get('/buses', [BusController::class, 'index'])->name('buses.index');
        Route::post('/buses', [BusController::class, 'store'])->name('buses.store');
        Route::put('/buses/{bus}/standard', [BusStandardController::class, 'update'])->name('buses.standard.update');
        Route::put('/buses/{bus}/visibility', [BusVisibilityController::class, 'update'])->name('buses.visibility.update');
        Route::delete('/buses/{bus}', [BusController::class, 'destroy'])->name('buses.destroy');
        Route::post('/buses/{bus}/members', [BusMemberController::class, 'store'])->name('buses.members.store');
        Route::delete('/buses/{bus}/members/{user}', [BusMemberController::class, 'destroy'])->name('buses.members.destroy');
    });
});
