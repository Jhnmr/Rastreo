<?php

use App\Http\Controllers\Api\ShipmentController;
use Illuminate\Support\Facades\Route;

// API para tiendas conectadas (ver docs/API.md). Se autentica con "Authorization: Bearer rst_...".
Route::prefix('v1')->middleware(['store.token', 'throttle:120,1'])->group(function () {
    Route::post('shipments', [ShipmentController::class, 'store'])->name('api.shipments.store');
    Route::get('shipments/{code}', [ShipmentController::class, 'show'])->name('api.shipments.show');
    Route::post('shipments/{code}/cancel', [ShipmentController::class, 'cancel'])->name('api.shipments.cancel');
});
