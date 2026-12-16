<?php

namespace App\Services;

use App\Models\Claim;
use App\Models\Shipment;
use App\Models\Store;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Avisa a la tienda de cada cambio de estado (POST JSON a su webhook).
 * El cuerpo va firmado: cabecera X-Rastreo-Signature = "sha256=" + HMAC-SHA256(cuerpo, secreto).
 * Si la tienda no responde, el error queda en el log y el envío sigue su curso.
 */
class WebhookSender
{
    public function statusChanged(Shipment $shipment, ?string $note = null): void
    {
        $store = $shipment->store;
        // Las recolecciones de devoluciones no son pedidos de la tienda: de ellas avisa el reclamo.
        if ($shipment->isReturn() || $store === null || ! $store->active || ! $store->webhook_url || ! $store->webhook_secret) {
            return;
        }

        $attempt = $shipment->status === 'delivered' ? $shipment->deliveryAttempts()->where('outcome', 'delivered')->latest('id')->first() : null;
        $body = json_encode([
            'event' => 'shipment.status_changed',
            'tracking_code' => $shipment->tracking_code,
            'tracking_url' => $shipment->trackingUrl(),
            'external_reference' => $shipment->external_reference,
            'status' => $shipment->status,
            'note' => $note,
            'attempts' => $shipment->attempts,
            'delivery_date' => $shipment->delivery_date?->toDateString(),
            'recipient_name' => $attempt?->recipient_name,
            'cod_collected' => $shipment->cod_collected,
            'courier' => $shipment->courier?->name,
            'occurred_at' => now()->toIso8601String(),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $this->post($store, (string) $body);
    }

    /** Un reclamo cambió: la tienda decide si devuelve el dinero de un pedido prepagado. */
    public function claimUpdated(Claim $claim): void
    {
        $shipment = $claim->shipment;
        $store = $shipment->store;
        if ($store === null || ! $store->active || ! $store->webhook_url || ! $store->webhook_secret) {
            return;
        }

        $this->post($store, (string) json_encode([
            'event' => 'claim.updated',
            'claim_code' => $claim->code,
            'tracking_code' => $shipment->tracking_code,
            'external_reference' => $shipment->external_reference,
            'type' => $claim->type,
            'status' => $claim->status,
            'decision' => $claim->decision,
            'refund_amount' => $claim->refund_amount,
            'currency' => $claim->currency,
            'automatic' => $claim->automatic,
            'return_tracking_code' => $claim->returnShipment?->tracking_code,
            'occurred_at' => now()->toIso8601String(),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private function post(Store $store, string $body): void
    {
        try {
            Http::timeout(5)
                ->withHeaders(['X-Rastreo-Signature' => 'sha256='.hash_hmac('sha256', $body, $store->webhook_secret)])
                ->withBody($body, 'application/json')
                ->post($store->webhook_url)
                ->throw();
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
