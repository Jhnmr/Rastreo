<?php

namespace App\Services;

use App\Models\Claim;
use App\Models\Shipment;
use App\Models\User;
use App\Notifications\ClaimUpdated;
use App\Support\Notifier;
use App\Support\Settings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Reclamos, devoluciones y reembolsos. Al entrar un reclamo se aplican las reglas automáticas:
 * una devolución a tiempo se aprueba y se programa la recolección, y un reembolso pequeño con foto
 * de un cliente sin reclamos recientes se aprueba solo. Todo lo demás lo decide una persona.
 */
class ClaimService
{
    /** Tipos que se pueden reembolsar solos (con foto). */
    private const AUTO_REFUND_TYPES = ['damaged', 'missing_item', 'wrong_item'];

    public function __construct(
        private readonly Settings $settings,
        private readonly ImageUploader $images,
        private readonly Notifier $notifier,
        private readonly WebhookSender $webhooks,
        private readonly ShipmentStatusService $statuses,
        private readonly EarningsService $earnings,
    ) {}

    public function windowDays(): int
    {
        return max(1, (int) $this->settings->get('claims.window_days', 7));
    }

    /** ¿El cliente puede reclamar sobre este envío ahora? null si sí; si no, el motivo. */
    public function cannotClaimReason(Shipment $shipment): ?string
    {
        if ($shipment->isReturn() || $shipment->status !== 'delivered' || $shipment->delivered_at === null) {
            return __('Solo se puede reclamar un pedido entregado.');
        }
        if ($shipment->claims()->whereIn('status', ['open', 'approved'])->exists()) {
            return __('Ya tienes un reclamo en curso para este pedido.');
        }
        if ($shipment->delivered_at->lt(now()->subDays($this->windowDays()))) {
            return __('El plazo para reclamar es de :days días después de la entrega. Escríbenos y lo revisamos.', ['days' => $this->windowDays()]);
        }

        return null;
    }

    /** @param  array{type: string, description: string, requested: string, amount?: ?float}  $data */
    public function open(Shipment $shipment, array $data, ?UploadedFile $photo): Claim
    {
        if ($reason = $this->cannotClaimReason($shipment)) {
            throw ValidationException::withMessages(['type' => $reason]);
        }

        $claim = $shipment->claims()->create([
            'type' => $data['type'],
            'description' => $data['description'],
            'requested' => $data['type'] === 'return_request' ? 'return_pickup' : $data['requested'],
            'amount' => $data['amount'] ?? null,
            'currency' => $shipment->currency ?: $this->earnings->currency(),
            'photo_path' => $photo ? $this->images->store($photo, Claim::FOLDER, 1600, Claim::DISK) : null,
        ]);

        $this->applyRules($claim);
        if ($claim->status === 'open') {
            $this->announce($claim);
        }

        return $claim->refresh();
    }

    /** Reglas automáticas. Solo aprueban; nunca rechazan sin que lo vea una persona. */
    public function applyRules(Claim $claim): void
    {
        $shipment = $claim->shipment;
        if ($claim->type === 'return_request' && $this->settings->get('claims.auto_returns', true)) {
            $this->approve($claim, 'return_pickup', null, __('Devolución aprobada automáticamente: pasaremos a recogerla.'), null, null);

            return;
        }

        $max = (float) $this->settings->get('claims.auto_approve_max', 0);
        $recent = Claim::query()->whereKeyNot($claim->id)->where('created_at', '>=', now()->subDays(90))
            ->whereHas('shipment', fn ($query) => $query
                ->when($shipment->customer_phone, fn ($query) => $query->where('customer_phone', $shipment->customer_phone), fn ($query) => $query->whereRaw('1 = 0'))
                ->when($shipment->customer_email, fn ($query) => $query->orWhere('customer_email', $shipment->customer_email)))
            ->exists();

        if ($claim->requested === 'refund' && in_array($claim->type, self::AUTO_REFUND_TYPES, true)
            && $claim->photo_path !== null && $claim->amount !== null && $claim->amount > 0
            && $max > 0 && $claim->amount <= $max && ! $recent) {
            $this->approve($claim, 'refund', $claim->amount, __('Reembolso aprobado automáticamente.'), null, null);
        }
    }

    /**
     * @param  string  $decision  refund · replacement · return_pickup · none
     */
    public function approve(Claim $claim, string $decision, ?float $refund, ?string $note, ?float $courierCharge, ?User $by): void
    {
        $this->ensureStatus($claim, ['open']);

        DB::transaction(function () use ($claim, $decision, $refund, $note, $courierCharge, $by) {
            $claim->update([
                'status' => 'approved',
                'decision' => $decision,
                'refund_amount' => $decision === 'refund' ? round((float) $refund, 2) : null,
                'decision_note' => $note,
                'automatic' => $by === null,
                'decided_by' => $by?->id,
                'decided_at' => now(),
            ]);
            if ($decision === 'return_pickup') {
                $claim->update(['return_shipment_id' => $this->createPickup($claim)->id]);
            }
            $courier = $claim->shipment->courier;
            if ($courierCharge !== null && $courierCharge > 0 && $courier && $by) {
                $this->earnings->adjust($courier, -$courierCharge, __('Reclamo :code', ['code' => $claim->code]), $by);
                $claim->update(['courier_charge' => round($courierCharge, 2)]);
            }
        });

        $this->announce($claim->refresh());
    }

    public function reject(Claim $claim, string $note, User $by): void
    {
        $this->ensureStatus($claim, ['open']);
        $claim->update(['status' => 'rejected', 'decision' => 'none', 'decision_note' => $note, 'decided_by' => $by->id, 'decided_at' => now()]);
        $this->announce($claim);
    }

    /** Ya se pagó el reembolso, se mandó el cambio o llegó la devolución a la bodega. */
    public function resolve(Claim $claim, ?string $note, ?User $by): void
    {
        $this->ensureStatus($claim, ['approved']);
        $claim->update(['status' => 'resolved', 'resolution_note' => $note, 'resolved_at' => now()]);
        $this->announce($claim);
    }

    /** Al llegar a la bodega una recolección, su reclamo queda resuelto. */
    public function onShipmentDelivered(Shipment $shipment): void
    {
        if (! $shipment->isReturn()) {
            return;
        }
        $claim = Claim::query()->where('return_shipment_id', $shipment->id)->where('status', 'approved')->first();
        if ($claim) {
            $this->resolve($claim, __('La devolución llegó a la bodega.'), null);
        }
    }

    /** La recolección: un envío al revés, de la casa del cliente a la bodega, que se asigna como cualquier otro. */
    private function createPickup(Claim $claim): Shipment
    {
        $original = $claim->shipment;
        $warehouse = (string) ($this->settings->get('claims.warehouse_address') ?: __('la bodega'));
        $pickup = Shipment::query()->create([
            'store_id' => $original->store_id,
            'kind' => 'return',
            'customer_name' => $original->customer_name,
            'customer_phone' => $original->customer_phone,
            'customer_email' => $original->customer_email,
            'locale' => $original->locale,
            'address' => $original->address,
            'city' => $original->city,
            'region' => $original->region,
            'address_reference' => $original->address_reference,
            'items' => $original->items,
            'package_size' => $original->package_size,
            'notes' => __('Recolección de devolución (reclamo :code, envío :tracking). Llevar a :warehouse.', [
                'code' => $claim->code, 'tracking' => $original->tracking_code, 'warehouse' => $warehouse,
            ]),
        ]);
        $pickup->events()->create(['status' => 'received', 'note' => __('Recolección de una devolución.')]);
        app(AssignmentService::class)->onCreated($pickup);

        return $pickup;
    }

    private function ensureStatus(Claim $claim, array $statuses): void
    {
        if (! in_array($claim->status, $statuses, true)) {
            throw ValidationException::withMessages(['status' => __('Este reclamo ya no está en ese paso.')]);
        }
    }

    private function announce(Claim $claim): void
    {
        $shipment = $claim->shipment;
        if ($shipment->customer_email && ($shipment->store === null || $shipment->store->notify_customers)) {
            $this->notifier->send($shipment->customer_email, $shipment->locale, new ClaimUpdated($claim));
        }
        $this->webhooks->claimUpdated($claim);
    }
}
