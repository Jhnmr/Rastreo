<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\User;
use App\Notifications\DeliveryAssigned;
use App\Notifications\ShipmentStatusChanged;
use App\Support\Notifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Único lugar donde cambia el estado de un envío: valida la transición, guarda el historial
 * y, ya guardado, avisa al cliente por correo y a la tienda por su webhook.
 */
class ShipmentStatusService
{
    /** Estados de los que se avisa al cliente por correo. */
    private const NOTIFY_CUSTOMER = ['on_the_way', 'failed', 'returned', 'delivered', 'cancelled'];

    public function __construct(
        private readonly Notifier $notifier,
        private readonly WebhookSender $webhooks,
    ) {}

    /** @param  array<string, mixed>  $extra  Columnas que cambian junto con el estado. */
    public function change(Shipment $shipment, string $status, ?string $note = null, ?User $user = null, array $extra = []): void
    {
        if (! $shipment->canMoveTo($status)) {
            throw ValidationException::withMessages(['status' => __('Este envío ya no se puede marcar así.')]);
        }

        DB::transaction(function () use ($shipment, $status, $note, $user, $extra) {
            $changes = ['status' => $status] + $extra;
            if ($status === 'delivered') {
                $changes['delivered_at'] = now();
                $changes['delivery_date'] = null;
            }
            $shipment->update($changes);
            $shipment->events()->create(['status' => $status, 'note' => $note, 'user_id' => $user?->id]);
        });

        $this->announce($shipment, $note);
    }

    /**
     * Asigna (o quita) el transportista. Un envío recibido o devuelto pasa a "asignado";
     * si se le quita el transportista antes de salir, vuelve a "recibido".
     */
    public function assign(Shipment $shipment, ?User $courier, ?User $user = null): void
    {
        // Mismo transportista: no cambia nada, salvo que el paquete volvió a la bodega y sale otra vez con él.
        if ((int) $shipment->courier_id === (int) $courier?->id && ($courier === null || $shipment->status !== 'returned')) {
            return;
        }

        if ($courier === null) {
            if ($shipment->status === 'assigned') {
                $this->change($shipment, 'received', __('Sin transportista asignado.'), $user, ['courier_id' => null, 'assigned_at' => null]);
            } elseif (in_array($shipment->status, ['on_the_way', 'failed'], true)) {
                throw ValidationException::withMessages(['courier_id' => __('El paquete está con el transportista: asígnalo a otra persona en lugar de dejarlo sin nadie.')]);
            } else {
                $shipment->update(['courier_id' => null, 'assigned_at' => null]);
            }

            return;
        }

        // Al cambiar de transportista, la parada va al final de su ruta.
        $attributes = ['courier_id' => $courier->id, 'assigned_at' => now(), 'route_position' => null];
        if (in_array($shipment->status, ['received', 'returned'], true)) {
            $this->change($shipment, 'assigned', null, $user, $attributes);
        } elseif (in_array($shipment->status, Shipment::OPEN_FOR_COURIER, true)) {
            $shipment->update($attributes);
            $shipment->events()->create(['status' => $shipment->status, 'note' => __('Reasignado a otro transportista.'), 'user_id' => $user?->id]);
        } else {
            throw ValidationException::withMessages(['courier_id' => __('Este envío ya terminó; no se puede asignar.')]);
        }

        if ($courier->id !== $user?->id) {
            $this->notifier->send($courier->email, $courier->locale ?: (string) config('app.locale'), new DeliveryAssigned($shipment));
        }
    }

    private function announce(Shipment $shipment, ?string $note): void
    {
        $shipment->refresh();
        $tellsCustomer = $shipment->store === null || $shipment->store->notify_customers;
        if ($tellsCustomer && $shipment->customer_email && in_array($shipment->status, self::NOTIFY_CUSTOMER, true)) {
            $this->notifier->send($shipment->customer_email, $shipment->locale, new ShipmentStatusChanged($shipment, $note));
        }
        $this->webhooks->statusChanged($shipment, $note);
    }
}
