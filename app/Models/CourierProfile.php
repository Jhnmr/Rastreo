<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Ficha laboral y del vehículo de un transportista, con su última ubicación conocida. */
#[Fillable([
    'user_id', 'national_id', 'hired_on', 'license_category', 'vehicle_type', 'vehicle_plate', 'vehicle_description',
    'daily_capacity', 'emergency_contact_name', 'emergency_contact_phone', 'notes',
    'last_latitude', 'last_longitude', 'last_accuracy', 'last_located_at',
])]
class CourierProfile extends Model
{
    public const VEHICLES = [
        'motorcycle' => 'Moto',
        'car' => 'Carro',
        'van' => 'Camioneta o panel',
        'bicycle' => 'Bicicleta',
        'on_foot' => 'A pie',
    ];

    /** @var array<string, mixed> */
    protected $attributes = ['vehicle_type' => 'motorcycle'];

    protected function casts(): array
    {
        return [
            'hired_on' => 'date',
            'daily_capacity' => 'integer',
            'last_latitude' => 'float',
            'last_longitude' => 'float',
            'last_accuracy' => 'integer',
            'last_located_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function vehicleLabel(): string
    {
        return __(self::VEHICLES[$this->vehicle_type] ?? $this->vehicle_type);
    }

    public function hasLocation(): bool
    {
        return $this->last_latitude !== null && $this->last_longitude !== null && $this->last_located_at !== null;
    }
}
