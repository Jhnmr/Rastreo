<?php

namespace App\Services;

use App\Models\Shipment;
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
        if ($store === null || ! $store->active || ! $store->webhook_url || ! $store->webhook_secret) {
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

        try {
            Http::timeout(5)
                ->withHeaders(['X-Rastreo-Signature' => 'sha256='.hash_hmac('sha256', (string) $body, $store->webhook_secret)])
                ->withBody((string) $body, 'application/json')
                ->post($store->webhook_url)
                ->throw();
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
