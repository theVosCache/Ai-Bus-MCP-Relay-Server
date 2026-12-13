<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\BusEventController;
use App\Http\Controllers\Api\V1\ListBusesController;
use App\Http\Controllers\Api\V1\ShowMeController;
use Illuminate\Support\Facades\Route;

// The relay API for aibus servers (docs/DESIGN.md): Sanctum tokens with the abilities bus:read and bus:write.
Route::prefix('v1')->middleware(['auth:sanctum', 'throttle:relay-api'])->name('api.')->group(function (): void {
    Route::get('me', ShowMeController::class)->middleware('abilities:bus:read')->name('me');
    Route::get('buses', ListBusesController::class)->middleware('abilities:bus:read')->name('buses.index');
    Route::get('buses/{bus}/events', [BusEventController::class, 'index'])->middleware('abilities:bus:read')->name('buses.events.index');
    Route::post('buses/{bus}/events', [BusEventController::class, 'store'])->middleware('abilities:bus:write')->name('buses.events.store');
});
