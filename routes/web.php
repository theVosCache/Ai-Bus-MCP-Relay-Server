<?php

declare(strict_types=1);

use App\Http\Controllers\Settings\ShowSecuritySettingsController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware('auth')->group(function (): void {
    Route::view('/dashboard', 'dashboard')->name('dashboard');
    Route::get('/settings/security', ShowSecuritySettingsController::class)->name('security.show');
});
