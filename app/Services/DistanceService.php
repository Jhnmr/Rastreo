<?php

namespace App\Services;

use App\Models\CourierLocation;
use App\Models\User;
use App\Support\Settings;
use Carbon\CarbonInterface;

/**
 * Kilómetros recorridos en un día, sumando los tramos entre los puntos del celular.
 * Se descartan los puntos poco precisos, los saltos imposibles y el temblor de estar quieto.
 */
class DistanceService
{
    /** Puntos con más error que esto (metros) no cuentan. */
    private const MAX_ACCURACY = 100;

    /** Tramos más cortos que esto (km) son el GPS moviéndose solo. */
    private const MIN_SEGMENT = 0.02;

    /** Más rápido que esto (km/h) es un error del GPS. */
    private const MAX_SPEED = 150;

    public function __construct(private readonly Settings $settings) {}

    public function kilometers(User $courier, CarbonInterface $day): float
    {
        $start = $day->copy()->timezone($this->settings->timezone())->startOfDay();
        $points = CourierLocation::query()
            ->where('user_id', $courier->id)
            ->whereBetween('recorded_at', [$start->copy()->utc(), $start->copy()->endOfDay()->utc()])
            ->where(fn ($query) => $query->whereNull('accuracy')->orWhere('accuracy', '<=', self::MAX_ACCURACY))
            ->orderBy('recorded_at')
            ->get(['latitude', 'longitude', 'recorded_at']);

        $total = 0.0;
        $previous = null;
        foreach ($points as $point) {
            if ($previous !== null) {
                $distance = self::haversine($previous->latitude, $previous->longitude, $point->latitude, $point->longitude);
                $hours = max(1, $previous->recorded_at->diffInSeconds($point->recorded_at, true)) / 3600;
                if ($distance < self::MIN_SEGMENT) {
                    continue; // quieto: se mide desde el mismo punto anterior
                }
                if ($distance / $hours <= self::MAX_SPEED) {
                    $total += $distance;
                } else {
                    continue; // salto imposible: se ignora este punto
                }
            }
            $previous = $point;
        }

        return round($total, 2);
    }

    /** Distancia en km entre dos coordenadas. */
    public static function haversine(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $rad = M_PI / 180;
        $a = sin(($lat2 - $lat1) * $rad / 2) ** 2 + cos($lat1 * $rad) * cos($lat2 * $rad) * sin(($lng2 - $lng1) * $rad / 2) ** 2;

        return 6371 * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
