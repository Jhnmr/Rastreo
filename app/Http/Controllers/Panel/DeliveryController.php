<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\DeliveryAttempt;
use App\Models\Shipment;
use App\Services\CourierCompliance;
use App\Services\DeliveryService;
use App\Services\LocationService;
use App\Services\RouteService;
use App\Services\ShipmentStatusService;
use App\Support\ActivityLogger;
use App\Support\Settings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * "Mi ruta": el transportista ve su ruta del día (solo lo que le asignaron), sale en camino,
 * entrega con prueba (foto, firma, quién recibe) o registra un intento fallido.
 */
class DeliveryController extends Controller
{
    /** La ruta del día: lo de hoy en orden, lo de los próximos días y lo terminado. */
    public function index(Request $request, RouteService $routes, CourierCompliance $compliance): View
    {
        $courier = $request->user();
        $done = $request->query('ver') === 'terminadas';
        $route = $routes->today($courier);

        return view('panel.deliveries.index', [
            'done' => $done,
            'route' => $route,
            'upcoming' => $done ? collect() : $routes->upcoming($courier),
            'finished' => $done ? Shipment::query()->where('courier_id', $courier->id)
                ->whereIn('status', ['delivered', 'returned'])->where('updated_at', '>=', now()->subDays(30))
                ->latest('updated_at')->limit(100)->get() : collect(),
            'pendingCount' => $route->count(),
            'mapsUrl' => $routes->mapsUrl($route),
            'mapsStops' => RouteService::MAPS_STOPS,
            'toCollect' => $routes->toCollect($route),
            'readyToStart' => $route->where('status', 'assigned')->count(),
            'documentProblems' => $compliance->problems($courier->loadMissing(['courierProfile', 'documents'])),
            'deliveredToday' => Shipment::query()->where('courier_id', $courier->id)->where('status', 'delivered')->where('delivered_at', '>=', app(Settings::class)->dayStartsAt())->count(),
        ]);
    }

    /** Sube o baja una parada de la ruta. */
    public function move(Request $request, Shipment $shipment, RouteService $routes): RedirectResponse
    {
        $this->authorizeCourier($request, $shipment);
        $data = $request->validate(['direction' => ['required', 'in:up,down']]);
        $routes->move($shipment, $data['direction']);

        return to_route('panel.deliveries.index')->withFragment('parada-'.$shipment->tracking_code);
    }

    /** "Salir a ruta": todo lo asignado para hoy pasa a "en camino" (y se avisa a cada cliente). */
    public function start(Request $request, RouteService $routes, ShipmentStatusService $statuses, ActivityLogger $logger): RedirectResponse
    {
        $started = 0;
        foreach ($routes->today($request->user())->where('status', 'assigned') as $shipment) {
            $statuses->change($shipment, 'on_the_way', null, $request->user());
            $started++;
        }
        if ($started > 0) {
            $logger->log('route.started', "Salió a ruta con {$started} paquetes");
        }

        return to_route('panel.deliveries.index')->with('status', trans_choice('Saliste a ruta con :count paquete. Avisamos al cliente.|Saliste a ruta con :count paquetes. Avisamos a los clientes.', $started, ['count' => $started]));
    }

    /** El celular manda dónde está mientras hay paquetes en la calle. */
    public function location(Request $request, LocationService $locations): JsonResponse
    {
        $data = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'numeric', 'min:0', 'max:100000'],
        ]);
        $saved = $locations->record($request->user(), (float) $data['latitude'], (float) $data['longitude'],
            isset($data['accuracy']) ? (int) round((float) $data['accuracy']) : null);

        return response()->json(['saved' => $saved, 'tracking' => $locations->shouldTrack($request->user())]);
    }

    public function show(Request $request, Shipment $shipment, DeliveryService $deliveries): View
    {
        $this->authorizeCourier($request, $shipment);

        return view('panel.deliveries.show', [
            'shipment' => $shipment->load('deliveryAttempts'),
            'needsPhoto' => $deliveries->requires('photo', $shipment),
            'needsSignature' => $deliveries->requires('signature', $shipment),
            'maxAttempts' => $deliveries->maxAttempts(),
            'reasons' => DeliveryAttempt::REASONS,
        ]);
    }

    /** "Voy en camino" (también para reintentar después de un intento fallido). */
    public function update(Request $request, Shipment $shipment, ShipmentStatusService $statuses, ActivityLogger $logger): RedirectResponse
    {
        $this->authorizeCourier($request, $shipment);
        $request->validate(['status' => ['required', 'in:on_the_way']]);

        $statuses->change($shipment, 'on_the_way', null, $request->user());
        $logger->log('shipment.on_the_way', "Envío {$shipment->tracking_code}: en camino", $shipment);

        return to_route('panel.deliveries.show', $shipment)->with('status', __('Marcado en camino. Avisamos al cliente.'));
    }

    public function deliver(Request $request, Shipment $shipment, DeliveryService $deliveries, ActivityLogger $logger): RedirectResponse
    {
        $this->authorizeCourier($request, $shipment);
        $data = $request->validate([
            'recipient_name' => ['required', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:500'],
            'collected' => ['nullable', 'boolean'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:12288'],
            'signature' => ['nullable', 'string', 'max:700000'],
            ...$this->locationRules(),
        ]);

        $deliveries->deliver($shipment, $request->user(), [
            'recipient_name' => $data['recipient_name'],
            'note' => $data['note'] ?? null,
            'collected' => $request->boolean('collected'),
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
        ], $request->file('photo'), $data['signature'] ?? null);

        $logger->log('shipment.delivered', "Envío {$shipment->tracking_code}: entregado a {$data['recipient_name']}", $shipment);

        return to_route('panel.deliveries.index')->with('status', __('¡Entrega registrada! Avisamos al cliente.'));
    }

    public function fail(Request $request, Shipment $shipment, DeliveryService $deliveries, ActivityLogger $logger): RedirectResponse
    {
        $this->authorizeCourier($request, $shipment);
        $data = $request->validate([
            'reason' => ['required', Rule::in(array_keys(DeliveryAttempt::REASONS))],
            'note' => ['nullable', 'string', 'max:500', 'required_if:reason,other'],
            'retry_on' => ['nullable', 'date', 'after_or_equal:today', 'before:'.now()->addDays(31)->toDateString()],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:12288'],
            ...$this->locationRules(),
        ]);

        $deliveries->fail($shipment, $request->user(), [
            'reason' => $data['reason'],
            'note' => $data['note'] ?? null,
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
        ], $request->file('photo'), isset($data['retry_on']) ? Carbon::parse($data['retry_on']) : null);

        $shipment->refresh();
        $logger->log('shipment.failed', "Envío {$shipment->tracking_code}: intento fallido ({$data['reason']})", $shipment);

        return to_route('panel.deliveries.index')->with('status', $shipment->status === 'returned'
            ? __('Intento registrado. Ya no quedan intentos: lleva el paquete de vuelta a la bodega.')
            : __('Intento fallido registrado. Avisamos al cliente.'));
    }

    /** Ubicación del celular al confirmar (opcional; servirá para calcular kilómetros). */
    private function locationRules(): array
    {
        return [
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
        ];
    }

    private function authorizeCourier(Request $request, Shipment $shipment): void
    {
        abort_unless($shipment->courier_id !== null && $shipment->courier_id === $request->user()->id, 404);
    }
}
