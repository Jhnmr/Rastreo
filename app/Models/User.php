<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Personas que entran al panel. Tres roles:
 * administrador (todo), despachador (envíos y transportistas) y transportista (solo sus entregas).
 */
#[Fillable(['name', 'email', 'password', 'role', 'phone', 'locale', 'active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_DISPATCHER = 'dispatcher';

    public const ROLE_COURIER = 'courier';

    public const ROLES = [
        self::ROLE_ADMIN => 'Administrador',
        self::ROLE_DISPATCHER => 'Despachador',
        self::ROLE_COURIER => 'Transportista',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'active' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isCourier(): bool
    {
        return $this->role === self::ROLE_COURIER;
    }

    /** Administra envíos: administrador o despachador. */
    public function managesShipments(): bool
    {
        return in_array($this->role, [self::ROLE_ADMIN, self::ROLE_DISPATCHER], true);
    }

    public function roleLabel(): string
    {
        return __(self::ROLES[$this->role] ?? $this->role);
    }

    /** @param  Builder<User>  $query */
    public function scopeCouriers(Builder $query): void
    {
        $query->where('role', self::ROLE_COURIER)->where('active', true);
    }

    /** @return HasMany<Shipment, $this> */
    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class, 'courier_id');
    }
}
