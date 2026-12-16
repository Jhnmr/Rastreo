<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\Zone;
use Illuminate\Database\Eloquent\Collection;

/** Encuentra la zona de un envío por su ciudad y, si no, por su provincia o departamento. */
class ZoneResolver
{
    /** @var Collection<int, Zone>|null */
    private ?Collection $zones = null;

    public function resolve(Shipment $shipment): ?Zone
    {
        $zones = $this->zones ??= Zone::query()->where('active', true)->orderBy('name')->get();

        return $zones->first(fn (Zone $zone) => $zone->covers($shipment->city))
            ?? $zones->first(fn (Zone $zone) => $zone->covers($shipment->region));
    }

    /** Pone la zona si el envío no tiene una. No guarda: el que llama decide cuándo. */
    public function fill(Shipment $shipment): void
    {
        if ($shipment->zone_id === null) {
            $shipment->zone_id = $this->resolve($shipment)?->id;
        }
    }

    public function forget(): void
    {
        $this->zones = null;
    }
}
