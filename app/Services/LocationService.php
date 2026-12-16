<?php

namespace App\Services;

use App\Models\CourierLocation;
use App\Models\CourierProfile;
use App\Models\Shipment;
use App\Models\User;
use App\Support\Settings;

/**
 * Ubicación del celular del transportista. Solo se guarda mientras tiene paquetes en la calle
 * (en camino o con un intento fallido) y como mucho un punto por intervalo.
 */
class LocationService
{
    public function __construct(private readonly Settings $settings) {}

    public function interval(): int
    {
        return min(300, max(30, (int) $this->settings->get('locations.interval', 45)));
    }

    public function keepDays(): int
    {
        return max(1, (int) $this->settings->get('locations.keep_days', 30));
    }

    /** ¿Debe compartir su ubicación ahora? */
    public function shouldTrack(User $courier): bool
    {
        return $courier->isCourier() && Shipment::query()->where('courier_id', $courier->id)->whereIn('status', ['on_the_way', 'failed'])->exists();
    }

    /** @return bool  false si no se guardó (sin paquetes en la calle o demasiado pronto). */
    public function record(User $courier, float $latitude, float $longitude, ?int $accuracy): bool
    {
        if (! $this->shouldTrack($courier)) {
            return false;
        }

        $profile = CourierProfile::query()->firstOrCreate(['user_id' => $courier->id]);
        // Un margen de 10 s por si el celular se adelanta un poco.
        if ($profile->last_located_at !== null && $profile->last_located_at->gt(now()->subSeconds($this->interval() - 10))) {
            return false;
        }

        $now = now();
        CourierLocation::query()->create([
            'user_id' => $courier->id,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'accuracy' => $accuracy,
            'recorded_at' => $now,
        ]);
        $profile->update([
            'last_latitude' => $latitude,
            'last_longitude' => $longitude,
            'last_accuracy' => $accuracy,
            'last_located_at' => $now,
        ]);

        return true;
    }

    public function prune(): int
    {
        return CourierLocation::query()->where('recorded_at', '<', now()->subDays($this->keepDays()))->delete();
    }
}
