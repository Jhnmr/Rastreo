<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\ClaimController;
use App\Http\Controllers\HelpController;
use App\Http\Controllers\Panel;
use App\Http\Controllers\PwaController;
use App\Http\Controllers\RatingController;
use App\Http\Controllers\TrackingController;
use Illuminate\Support\Facades\Route;

// Público: el cliente rastrea su pedido con el código, sin cuenta.
Route::redirect('/', '/seguimiento');
// App instalable del personal (PWA).
Route::get('/manifest.webmanifest', [PwaController::class, 'manifest'])->name('pwa.manifest');
Route::get('/sin-conexion', [PwaController::class, 'offline'])->name('pwa.offline');

Route::get('/seguimiento', [TrackingController::class, 'index'])->middleware('throttle:20,1')->name('tracking.index');
Route::get('/seguimiento/{code}', [TrackingController::class, 'show'])->middleware('throttle:30,1')->name('tracking.show');
Route::get('/seguimiento/{code}/reclamo', [ClaimController::class, 'show'])->middleware('throttle:30,1')->name('tracking.claim');
Route::post('/seguimiento/{code}/reclamo', [ClaimController::class, 'store'])->middleware('throttle:5,1')->name('tracking.claim.store');
Route::get('/ayuda', [HelpController::class, 'customer'])->name('help.customer');
Route::post('/seguimiento/{code}/calificar', [RatingController::class, 'store'])->middleware('throttle:5,1')->name('tracking.rate');

// Personal: administradores, despachadores y transportistas.
Route::middleware('guest')->group(function () {
    Route::get('/entrar', [LoginController::class, 'show'])->name('login');
    Route::post('/entrar', [LoginController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
});
Route::post('/salir', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

Route::prefix('panel')->name('panel.')->middleware('auth')->group(function () {
    Route::get('/', Panel\HomeController::class)->name('home');
    Route::get('ayuda', [HelpController::class, 'staff'])->name('help.staff');
    Route::get('gastos/{expense}/comprobante', [Panel\ExpenseController::class, 'receipt'])->name('expenses.receipt');

    // "Mis entregas": la pantalla del transportista, pensada para el celular.
    Route::middleware('can:deliver')->group(function () {
        Route::get('entregas', [Panel\DeliveryController::class, 'index'])->name('deliveries.index');
        Route::get('entregas/{shipment}', [Panel\DeliveryController::class, 'show'])->name('deliveries.show');
        Route::put('entregas/{shipment}', [Panel\DeliveryController::class, 'update'])->name('deliveries.update');
        Route::post('entregas/{shipment}/entregado', [Panel\DeliveryController::class, 'deliver'])->middleware('throttle:20,1')->name('deliveries.deliver');
        Route::post('entregas/{shipment}/fallido', [Panel\DeliveryController::class, 'fail'])->middleware('throttle:20,1')->name('deliveries.fail');
        Route::post('entregas/{shipment}/orden', [Panel\DeliveryController::class, 'move'])->name('deliveries.move');
        Route::post('ruta/salir', [Panel\DeliveryController::class, 'start'])->name('deliveries.start');
        Route::post('ubicacion', [Panel\DeliveryController::class, 'location'])->middleware('throttle:10,1')->name('location');
        Route::get('mis-gastos', [Panel\ExpenseController::class, 'mine'])->name('expenses.mine');
        Route::post('mis-gastos', [Panel\ExpenseController::class, 'store'])->middleware('throttle:20,1')->name('expenses.store');
        Route::get('mis-pagos', [Panel\PayController::class, 'mine'])->name('pay.mine');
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
        Route::post('envios/asignar', [Panel\ShipmentController::class, 'bulkAssign'])->name('shipments.bulk-assign');
        Route::post('envios/asignar-automatico', [Panel\ShipmentController::class, 'autoAssign'])->name('shipments.auto-assign');

        // Mapa y rutas del día.
        Route::get('mapa', [Panel\DispatchController::class, 'index'])->name('dispatch.index');
        Route::get('rutas/{user}', [Panel\DispatchController::class, 'route'])->name('dispatch.route');
        Route::post('rutas/parada/{shipment}', [Panel\DispatchController::class, 'move'])->name('dispatch.move');

        // Cierre de caja del día.
        Route::get('caja', [Panel\CashClosingController::class, 'index'])->name('closings.index');
        Route::post('caja/{user}', [Panel\CashClosingController::class, 'store'])->name('closings.store');
        Route::delete('caja/cierre/{closing}', [Panel\CashClosingController::class, 'destroy'])->name('closings.destroy');
    });

    // Solo administradores: equipo, tiendas conectadas, ajustes y actividad.
    Route::middleware('can:admin')->group(function () {
        Route::get('equipo', [Panel\UserController::class, 'index'])->name('users.index');
        Route::get('equipo/nuevo', [Panel\UserController::class, 'create'])->name('users.create');
        Route::post('equipo', [Panel\UserController::class, 'store'])->name('users.store');
        Route::get('equipo/{user}/editar', [Panel\UserController::class, 'edit'])->name('users.edit');
        Route::put('equipo/{user}', [Panel\UserController::class, 'update'])->name('users.update');
        Route::post('equipo/{user}/contrasena', [Panel\UserController::class, 'resetPassword'])->name('users.password');

        // Ficha del transportista y sus documentos.
        Route::get('equipo/{user}/ficha', [Panel\CourierController::class, 'show'])->name('couriers.show');
        Route::put('equipo/{user}/ficha', [Panel\CourierController::class, 'update'])->name('couriers.update');
        Route::post('equipo/{user}/documentos', [Panel\CourierController::class, 'storeDocument'])->name('couriers.documents.store');
        Route::delete('equipo/{user}/documentos/{document}', [Panel\CourierController::class, 'destroyDocument'])->name('couriers.documents.destroy');
        Route::get('equipo/{user}/documentos/{document}', [Panel\CourierController::class, 'file'])->name('couriers.documents.file');

        // Pagos, gastos y reportes.
        Route::get('pagos', [Panel\PayController::class, 'index'])->name('pay.index');
        Route::get('pagos/{user}', [Panel\PayController::class, 'show'])->name('pay.show');
        Route::post('pagos/{user}/ajuste', [Panel\PayController::class, 'adjust'])->name('pay.adjust');
        Route::post('pagos/{user}/liquidar', [Panel\PayController::class, 'settle'])->name('pay.settle');
        Route::get('gastos', [Panel\ExpenseController::class, 'index'])->name('expenses.index');
        Route::put('gastos/{expense}', [Panel\ExpenseController::class, 'review'])->name('expenses.review');
        Route::get('reportes', [Panel\ReportController::class, 'index'])->name('reports.index');

        // Reclamos y devoluciones.
        Route::get('reclamos', [Panel\ClaimController::class, 'index'])->name('claims.index');
        Route::get('reclamos/{claim}', [Panel\ClaimController::class, 'show'])->name('claims.show');
        Route::put('reclamos/{claim}', [Panel\ClaimController::class, 'decide'])->name('claims.decide');
        Route::post('reclamos/{claim}/resolver', [Panel\ClaimController::class, 'resolve'])->name('claims.resolve');
        Route::get('reclamos/{claim}/foto', [Panel\ClaimController::class, 'photo'])->name('claims.photo');

        // Preguntas frecuentes de la ayuda.
        Route::get('preguntas', [Panel\HelpArticleController::class, 'index'])->name('help.index');
        Route::get('preguntas/nueva', [Panel\HelpArticleController::class, 'create'])->name('help.create');
        Route::post('preguntas', [Panel\HelpArticleController::class, 'store'])->name('help.store');
        Route::get('preguntas/{article}/editar', [Panel\HelpArticleController::class, 'edit'])->name('help.edit');
        Route::put('preguntas/{article}', [Panel\HelpArticleController::class, 'update'])->name('help.update');
        Route::delete('preguntas/{article}', [Panel\HelpArticleController::class, 'destroy'])->name('help.destroy');

        Route::get('zonas', [Panel\ZoneController::class, 'index'])->name('zones.index');
        Route::get('zonas/nueva', [Panel\ZoneController::class, 'create'])->name('zones.create');
        Route::post('zonas', [Panel\ZoneController::class, 'store'])->name('zones.store');
        Route::get('zonas/{zone}/editar', [Panel\ZoneController::class, 'edit'])->name('zones.edit');
        Route::put('zonas/{zone}', [Panel\ZoneController::class, 'update'])->name('zones.update');
        Route::delete('zonas/{zone}', [Panel\ZoneController::class, 'destroy'])->name('zones.destroy');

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
