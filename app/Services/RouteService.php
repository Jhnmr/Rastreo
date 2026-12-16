<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * La ruta del día de un transportista: sus paquetes pendientes para hoy (o atrasados,
 * o sin fecha) en el orden que él o el despachador eligieron.
 */
class RouteService
{
    /** Google Maps acepta 9 paradas intermedias más el destino en un enlace. */
    public const MAPS_STOPS = 10;

    public function __construct(private readonly Settings $settings) {}

    /** @return Collection<int, Shipment> */
    public function today(User $courier): Collection
    {
        return Shipment::query()
            ->where('courier_id', $courier->id)
            ->whereIn('status', Shipment::OPEN_FOR_COURIER)
            ->where(fn ($query) => $query->whereNull('delivery_date')->orWhereDate('delivery_date', '<=', $this->settings->today()->toDateString()))
            ->orderByRaw('route_position is null')
            ->orderBy('route_position')
            ->orderByRaw("case status when 'on_the_way' then 0 when 'failed' then 1 else 2 end")
            ->orderByRaw('delivery_date is null')
            ->orderBy('delivery_date')
            ->orderBy('assigned_at')
            ->orderBy('id')
            ->get();
    }

    /** @return Collection<int, Shipment> Lo asignado para los próximos días. */
    public function upcoming(User $courier): Collection
    {
        return Shipment::query()
            ->where('courier_id', $courier->id)
            ->whereIn('status', Shipment::OPEN_FOR_COURIER)
            ->whereDate('delivery_date', '>', $this->settings->today()->toDateString())
            ->orderBy('delivery_date')
            ->orderBy('id')
            ->limit(100)
            ->get();
    }

    /** Sube o baja una parada y vuelve a numerar la ruta de 1 en adelante. */
    public function move(Shipment $shipment, string $direction): void
    {
        $route = $this->today($shipment->courier)->values();
        $index = $route->search(fn (Shipment $stop) => $stop->id === $shipment->id);
        if ($index === false) {
            return;
        }
        $target = $direction === 'up' ? $index - 1 : $index + 1;
        if ($target < 0 || $target >= $route->count()) {
            return;
        }

        $ids = $route->pluck('id')->all();
        [$ids[$index], $ids[$target]] = [$ids[$target], $ids[$index]];
        $this->saveOrder($ids);
    }

    /** @param  list<int>  $ids  En el orden de la ruta. */
    public function saveOrder(array $ids): void
    {
        DB::transaction(function () use ($ids) {
            foreach (array_values($ids) as $position => $id) {
                Shipment::query()->whereKey($id)->update(['route_position' => $position + 1]);
            }
        });
    }

    /**
     * Enlace de Google Maps con las primeras paradas, en orden, desde donde está el celular.
     *
     * @param  Collection<int, Shipment>  $stops
     */
    public function mapsUrl(Collection $stops): ?string
    {
        $addresses = $stops->take(self::MAPS_STOPS)->map(fn (Shipment $stop) => $stop->fullAddress())->filter()->values();
        if ($addresses->isEmpty()) {
            return null;
        }
        $query = ['api' => 1, 'destination' => $addresses->last(), 'travelmode' => 'driving'];
        if ($addresses->count() > 1) {
            $query['waypoints'] = $addresses->slice(0, -1)->join('|');
        }

        return 'https://www.google.com/maps/dir/?'.http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * Total por cobrar en la ruta, por moneda: ['CRC' => 25000.0, ...].
     *
     * @param  Collection<int, Shipment>  $stops
     * @return array<string, float>
     */
    public function toCollect(Collection $stops): array
    {
        return $stops->filter->collectsOnDelivery()
            ->groupBy(fn (Shipment $stop) => $stop->currency ?? '')
            ->map(fn ($group) => round($group->sum(fn (Shipment $stop) => (float) $stop->cod_amount), 2))
            ->all();
    }
}
