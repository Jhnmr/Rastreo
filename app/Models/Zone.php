<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Zona de reparto. Un envío cae en la zona cuya lista de lugares incluye su ciudad
 * (o, si no, su provincia o departamento). Los transportistas de la zona la reparten.
 */
#[Fillable(['name', 'color', 'delivery_bonus', 'places', 'notes', 'active'])]
class Zone extends Model
{
    /** @var array<string, mixed> */
    protected $attributes = ['active' => true, 'color' => '#0d6efd'];

    protected function casts(): array
    {
        return ['places' => 'array', 'active' => 'boolean', 'delivery_bonus' => 'float'];
    }

    /** @return BelongsToMany<User, $this> */
    public function couriers(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    /** @return HasMany<Shipment, $this> */
    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }

    /** Sin mayúsculas, tildes ni espacios de más: "San José " y "san jose" son el mismo lugar. */
    public static function normalize(?string $place): string
    {
        return Str::of((string) $place)->ascii()->lower()->squish()->toString();
    }

    public function covers(?string $place): bool
    {
        $place = self::normalize($place);

        return $place !== '' && in_array($place, array_map(self::normalize(...), $this->places ?? []), true);
    }
}
