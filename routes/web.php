<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Panel;
use App\Http\Controllers\TrackingController;
use Illuminate\Support\Facades\Route;

// Público: el cliente rastrea su pedido con el código, sin cuenta.
Route::redirect('/', '/seguimiento');
Route::get('/seguimiento', [TrackingController::class, 'index'])->middleware('throttle:20,1')->name('tracking.index');
Route::get('/seguimiento/{code}', [TrackingController::class, 'show'])->middleware('throttle:30,1')->name('tracking.show');

// Personal: administradores, despachadores y transportistas.
Route::middleware('guest')->group(function () {
    Route::get('/entrar', [LoginController::class, 'show'])->name('login');
    Route::post('/entrar', [LoginController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
});
Route::post('/salir', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

Route::prefix('panel')->name('panel.')->middleware('auth')->group(function () {
    Route::get('/', Panel\HomeController::class)->name('home');

    // "Mis entregas": la pantalla del transportista, pensada para el celular.
    Route::middleware('can:deliver')->group(function () {
        Route::get('entregas', [Panel\DeliveryController::class, 'index'])->name('deliveries.index');
        Route::get('entregas/{shipment}', [Panel\DeliveryController::class, 'show'])->name('deliveries.show');
        Route::put('entregas/{shipment}', [Panel\DeliveryController::class, 'update'])->name('deliveries.update');
        Route::post('entregas/{shipment}/entregado', [Panel\DeliveryController::class, 'deliver'])->middleware('throttle:20,1')->name('deliveries.deliver');
        Route::post('entregas/{shipment}/fallido', [Panel\DeliveryController::class, 'fail'])->middleware('throttle:20,1')->name('deliveries.fail');
    });

    // Envíos: administradores y despachadores.
    Route::middleware('can:manage-shipments')->group(function () {
        Route::get('envios', [Panel\ShipmentController::class, 'index'])->name('shipments.index');
        Route::get('envios/nuevo', [Panel\ShipmentController::class, 'create'])->name('shipments.create');
        Route::post('envios', [Panel\ShipmentController::class, 'store'])->name('shipments.store');
        Route::get('envios/{shipment}', [Panel\ShipmentController::class, 'show'])->name('shipments.show');
        Route::put('envios/{shipment}', [Panel\ShipmentController::class, 'update'])->name('shipments.update');
        Route::put('envios/{shipment}/estado', [Panel\ShipmentController::class, 'status'])->name('shipments.status');
        Route::get('envios/{shipment}/intentos/{attempt}/{kind}', [Panel\ShipmentController::class, 'file'])
            ->whereIn('kind', ['foto', 'firma'])->name('shipments.file');
    });

    // Solo administradores: equipo, tiendas conectadas, ajustes y actividad.
    Route::middleware('can:admin')->group(function () {
        Route::get('equipo', [Panel\UserController::class, 'index'])->name('users.index');
        Route::get('equipo/nuevo', [Panel\UserController::class, 'create'])->name('users.create');
        Route::post('equipo', [Panel\UserController::class, 'store'])->name('users.store');
        Route::get('equipo/{user}/editar', [Panel\UserController::class, 'edit'])->name('users.edit');
        Route::put('equipo/{user}', [Panel\UserController::class, 'update'])->name('users.update');
        Route::post('equipo/{user}/contrasena', [Panel\UserController::class, 'resetPassword'])->name('users.password');

        Route::get('tiendas', [Panel\StoreController::class, 'index'])->name('stores.index');
        Route::get('tiendas/nueva', [Panel\StoreController::class, 'create'])->name('stores.create');
        Route::post('tiendas', [Panel\StoreController::class, 'store'])->name('stores.store');
        Route::get('tiendas/{store}/editar', [Panel\StoreController::class, 'edit'])->name('stores.edit');
        Route::put('tiendas/{store}', [Panel\StoreController::class, 'update'])->name('stores.update');
        Route::post('tiendas/{store}/token', [Panel\StoreController::class, 'token'])->name('stores.token');

        Route::get('ajustes', [Panel\SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('ajustes', [Panel\SettingsController::class, 'update'])->name('settings.update');
        Route::get('actividad', Panel\ActivityController::class)->name('activity.index');
    });
});
