<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\DeliveryAttempt;
use App\Models\Shipment;
use App\Services\DeliveryService;
use App\Services\ShipmentStatusService;
use App\Support\ActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * "Mis entregas": el transportista ve solo lo que le asignaron, sale en camino,
 * entrega con prueba (foto, firma, quién recibe) o registra un intento fallido.
 */
class DeliveryController extends Controller
{
    public function index(Request $request): View
    {
        $done = $request->query('ver') === 'terminadas';

        $shipments = Shipment::query()
            ->where('courier_id', $request->user()->id)
            ->when($done,
                fn ($query) => $query->whereIn('status', ['delivered', 'returned'])->where('updated_at', '>=', now()->subDays(30))->latest('updated_at'),
                // Primero lo que va en camino, luego los reintentos (por fecha) y después lo nuevo.
                fn ($query) => $query->whereIn('status', Shipment::OPEN_FOR_COURIER)
                    ->orderByRaw("case status when 'on_the_way' then 0 when 'failed' then 1 else 2 end")
                    ->orderByRaw('delivery_date is null')
                    ->orderBy('delivery_date')
                    ->oldest('assigned_at'))
            ->limit(100)
            ->get();

        return view('panel.deliveries.index', [
            'shipments' => $shipments,
            'done' => $done,
            'pendingCount' => Shipment::query()->where('courier_id', $request->user()->id)->whereIn('status', Shipment::OPEN_FOR_COURIER)->count(),
        ]);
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
