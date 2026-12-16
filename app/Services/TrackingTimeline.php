<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\ShipmentEvent;
use Carbon\CarbonInterface;

/**
 * Línea de tiempo del seguimiento: Recibido → Asignado → En camino → Entregado,
 * con los desvíos a la vista (intento fallido, reprogramado, devuelto o cancelado).
 * Cada paso tiene un estado: done, current, todo o bad (algo salió mal).
 */
class TrackingTimeline
{
    private const ORDER = ['received' => 0, 'assigned' => 1, 'on_the_way' => 2, 'failed' => 2, 'returned' => 2, 'delivered' => 3];

    /**
     * @return list<array{key: string, label: string, state: string, at: ?CarbonInterface, detail: ?string}>
     */
    public function steps(Shipment $shipment): array
    {
        $events = $this->loadedEvents($shipment);
        $first = fn (string $status) => $events->first(fn (ShipmentEvent $event) => $event->status === $status)?->created_at;
        $last = fn (string $status) => $events->last(fn (ShipmentEvent $event) => $event->status === $status)?->created_at;

        // Si se canceló, la línea muestra hasta dónde llegó antes de cancelarse.
        $reached = $shipment->status === 'cancelled'
            ? ($events->last(fn (ShipmentEvent $event) => $event->status !== 'cancelled')?->status ?? 'received')
            : $shipment->status;
        $progress = self::ORDER[$reached] ?? 0;

        $steps = [];
        foreach ([
            'received' => [__('Recibido'), $shipment->created_at],
            'assigned' => [__('Asignado'), $shipment->assigned_at ?? $last('assigned')],
            'on_the_way' => [__('En camino'), $last('on_the_way')],
            'delivered' => [__('Entregado'), $first('delivered')],
        ] as $key => [$label, $at]) {
            $index = self::ORDER[$key];
            $state = match (true) {
                $index < $progress, $reached === 'delivered' => 'done',
                $index === $progress => 'current',
                default => 'todo',
            };
            $steps[] = ['key' => $key, 'label' => $label, 'state' => $state, 'at' => $state === 'todo' ? null : $at, 'detail' => null];
        }

        // Desvíos: se insertan antes del último paso para que se lean en orden.
        $final = array_pop($steps);
        if (in_array($reached, ['failed', 'returned'], true) || ($reached === 'on_the_way' && $shipment->attempts > 0)) {
            $steps[count($steps) - 1]['state'] = $reached === 'on_the_way' ? 'current' : 'done';
            $steps[] = [
                'key' => 'failed',
                'label' => trans_choice('Intento fallido|:count intentos fallidos', max(1, $shipment->attempts), ['count' => $shipment->attempts]),
                'state' => $reached === 'failed' ? 'bad' : 'done',
                'at' => $last('failed'),
                'detail' => $reached === 'failed' && $shipment->delivery_date
                    ? __('Reprogramado para el :date', ['date' => $shipment->delivery_date->translatedFormat('l j \d\e F')])
                    : null,
            ];
        }
        if ($reached === 'returned') {
            $final = ['key' => 'returned', 'label' => __('Devuelto a la bodega'), 'state' => 'bad', 'at' => $last('returned'), 'detail' => __('Escríbenos para coordinar una nueva entrega.')];
        }
        $steps[] = $final;

        if ($shipment->status === 'cancelled') {
            $steps = array_values(array_filter($steps, fn ($step) => in_array($step['state'], ['done', 'bad'], true)));
            $steps[] = ['key' => 'cancelled', 'label' => __('Cancelado'), 'state' => 'bad', 'at' => $last('cancelled'), 'detail' => null];
        }

        return $steps;
    }

    /**
     * Historial público, del más nuevo al más viejo.
     *
     * @return list<array{label: string, at: CarbonInterface, note: ?string}>
     */
    public function events(Shipment $shipment): array
    {
        return $this->loadedEvents($shipment)
            ->map(fn (ShipmentEvent $event) => [
                'label' => __(Shipment::STATUSES[$event->status] ?? $event->status),
                'at' => $event->created_at,
                'note' => $event->note,
            ])
            ->reverse()
            ->values()
            ->all();
    }

    private function loadedEvents(Shipment $shipment)
    {
        return $shipment->relationLoaded('events') ? $shipment->events : $shipment->events()->get();
    }
}
