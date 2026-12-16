<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Support\Collection;
use Throwable;

/**
 * Asignación automática. Entre los transportistas activos que cubren la zona del envío
 * (los que no tienen zonas cubren todas), con documentos al día y espacio en su día,
 * le toca al que tiene menos paquetes pendientes. Así la carga queda pareja.
 */
class AssignmentService
{
    public function __construct(
        private readonly ShipmentStatusService $statuses,
        private readonly CourierCompliance $compliance,
        private readonly Settings $settings,
    ) {}

    public function isAutomatic(): bool
    {
        return $this->settings->get('assignment.mode', 'manual') === 'auto';
    }

    /** Llamado al entrar un envío nuevo: solo asigna si el modo automático está encendido. */
    public function onCreated(Shipment $shipment, ?User $by = null): ?User
    {
        return $this->isAutomatic() && $shipment->courier_id === null ? $this->autoAssign($shipment, $by) : null;
    }

    /** @return Collection<int, User> Ordenados del más libre al más cargado. */
    public function candidates(Shipment $shipment): Collection
    {
        $couriers = User::query()->couriers()
            ->with(['courierProfile', 'documents', 'zones:id'])
            ->withCount(['shipments as open_count' => fn ($query) => $query->whereIn('status', Shipment::OPEN_FOR_COURIER)])
            ->get();

        $day = $shipment->delivery_date?->toDateString() ?? $this->settings->today()->toDateString();
        $requireDocuments = (bool) $this->settings->get('assignment.require_documents', true);

        return $couriers
            ->filter(fn (User $courier) => $courier->zones->isEmpty() || ($shipment->zone_id !== null && $courier->zones->contains('id', $shipment->zone_id)))
            ->reject(fn (User $courier) => $requireDocuments && $this->compliance->isBlocked($courier))
            ->filter(function (User $courier) use ($day) {
                $capacity = $courier->courierProfile?->daily_capacity;

                return $capacity === null || $this->loadOn($courier, $day) < $capacity;
            })
            // A igualdad de carga, primero quien cubre la zona en particular y luego por nombre.
            ->sortBy([
                ['open_count', 'asc'],
                fn (User $a, User $b) => $b->zones->isNotEmpty() <=> $a->zones->isNotEmpty(),
                ['name', 'asc'],
            ])
            ->values();
    }

    public function autoAssign(Shipment $shipment, ?User $by = null): ?User
    {
        if (! in_array($shipment->status, ['received', 'returned'], true)) {
            return null;
        }
        $courier = $this->candidates($shipment)->first();
        if ($courier === null) {
            return null;
        }
        try {
            $this->statuses->assign($shipment, $courier, $by);
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }

        return $courier;
    }

    /**
     * Asigna todos los envíos que esperan transportista.
     *
     * @return array{assigned: int, left: int}
     */
    public function assignPending(?User $by = null): array
    {
        $assigned = 0;
        $left = 0;
        Shipment::query()->whereIn('status', ['received', 'returned'])
            ->orderByRaw('delivery_date is null')->orderBy('delivery_date')->orderBy('id')
            ->limit(500)
            ->get()
            ->each(function (Shipment $shipment) use ($by, &$assigned, &$left) {
                $this->autoAssign($shipment, $by) ? $assigned++ : $left++;
            });

        return ['assigned' => $assigned, 'left' => $left];
    }

    /** Paquetes que ya tiene para ese día (los sin fecha cuentan para hoy). */
    private function loadOn(User $courier, string $day): int
    {
        return Shipment::query()->where('courier_id', $courier->id)
            ->whereIn('status', Shipment::OPEN_FOR_COURIER)
            ->where(fn ($query) => $query->whereDate('delivery_date', $day)
                ->when($day === $this->settings->today()->toDateString(), fn ($query) => $query->orWhereNull('delivery_date')))
            ->count();
    }
}
