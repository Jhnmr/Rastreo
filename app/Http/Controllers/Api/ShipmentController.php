<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Models\Store;
use App\Services\AssignmentService;
use App\Services\ShipmentStatusService;
use App\Support\TrackingCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** API para tiendas conectadas. Documentada en docs/API.md. */
class ShipmentController extends Controller
{
    /**
     * Crea un envío. Si la tienda ya mandó esa misma referencia, devuelve el que existe (200)
     * en lugar de duplicarlo, así puede reintentar sin miedo.
     */
    public function store(Request $request, AssignmentService $assignments): JsonResponse
    {
        $store = $this->connectedStore($request);
        $data = $request->validate([
            'external_reference' => ['required', 'string', 'max:60'],
            'customer.name' => ['required', 'string', 'max:120'],
            'customer.phone' => ['nullable', 'string', 'max:30'],
            'customer.email' => ['nullable', 'email', 'max:255'],
            'locale' => ['nullable', Rule::in(array_keys((array) config('rastreo.locales')))],
            'address.line' => ['required', 'string', 'max:255'],
            'address.city' => ['nullable', 'string', 'max:120'],
            'address.region' => ['nullable', 'string', 'max:120'],
            'address.reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'package_size' => ['nullable', Rule::in(array_keys(Shipment::SIZES))],
            'items' => ['nullable', 'array', 'max:50'],
            'items.*.name' => ['required', 'string', 'max:120'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:9999'],
            'cash_on_delivery.amount' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'cash_on_delivery.currency' => ['nullable', 'string', 'size:3', 'required_with:cash_on_delivery.amount'],
        ]);

        $existing = $store->shipments()->where('external_reference', $data['external_reference'])->first();
        if ($existing) {
            return response()->json($this->resource($existing), 200);
        }

        $shipment = DB::transaction(function () use ($store, $data) {
            $shipment = $store->shipments()->create([
                'external_reference' => $data['external_reference'],
                'customer_name' => $data['customer']['name'],
                'customer_phone' => $data['customer']['phone'] ?? null,
                'customer_email' => $data['customer']['email'] ?? null,
                'locale' => $data['locale'] ?? config('app.locale'),
                'address' => $data['address']['line'],
                'city' => $data['address']['city'] ?? null,
                'region' => $data['address']['region'] ?? null,
                'address_reference' => $data['address']['reference'] ?? null,
                'notes' => $data['notes'] ?? null,
                'package_size' => $data['package_size'] ?? 'small',
                'items' => array_map(fn ($item) => ['name' => $item['name'], 'quantity' => (int) $item['quantity']], $data['items'] ?? []),
                'cod_amount' => $data['cash_on_delivery']['amount'] ?? null,
                'currency' => isset($data['cash_on_delivery']['currency']) ? strtoupper($data['cash_on_delivery']['currency']) : null,
            ]);
            $shipment->events()->create(['status' => 'received']);

            return $shipment;
        });
        $assignments->onCreated($shipment);

        return response()->json($this->resource($shipment->fresh()), 201);
    }

    public function show(Request $request, string $code): JsonResponse
    {
        return response()->json($this->resource($this->find($request, $code)));
    }

    public function cancel(Request $request, string $code, ShipmentStatusService $statuses): JsonResponse
    {
        $shipment = $this->find($request, $code);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:500']]);
        if (! $shipment->canMoveTo('cancelled')) {
            return response()->json(['message' => 'Este envío ya no se puede cancelar.', 'status' => $shipment->status], 409);
        }
        $statuses->change($shipment, 'cancelled', $data['reason'] ?? null);

        return response()->json($this->resource($shipment->fresh()));
    }

    private function connectedStore(Request $request): Store
    {
        return $request->attributes->get('store');
    }

    private function find(Request $request, string $code): Shipment
    {
        return $this->connectedStore($request)->shipments()->where('tracking_code', TrackingCode::normalize($code))->firstOrFail();
    }

    /** @return array<string, mixed> */
    private function resource(Shipment $shipment): array
    {
        $attempt = $shipment->status === 'delivered' ? $shipment->deliveryAttempts()->where('outcome', 'delivered')->latest('id')->first() : null;

        return [
            'tracking_code' => $shipment->tracking_code,
            'tracking_url' => $shipment->trackingUrl(),
            'external_reference' => $shipment->external_reference,
            'status' => $shipment->status,
            'status_label' => $shipment->statusLabel(),
            'courier' => $shipment->courier?->name,
            'zone' => $shipment->zone?->name,
            'attempts' => $shipment->attempts,
            'delivery_date' => $shipment->delivery_date?->toDateString(),
            'delivered_at' => $shipment->delivered_at?->toIso8601String(),
            'recipient_name' => $attempt?->recipient_name,
            'cod_collected' => $shipment->cod_collected,
            'created_at' => $shipment->created_at?->toIso8601String(),
        ];
    }
}
