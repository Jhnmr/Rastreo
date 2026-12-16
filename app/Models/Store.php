<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Una tienda (u otro sistema) conectada por la API. Manda envíos con su token y,
 * si tiene webhook, recibe cada cambio de estado firmado con su secreto.
 */
#[Fillable(['name', 'webhook_url', 'notify_customers', 'active'])]
#[Hidden(['token_hash', 'webhook_secret'])]
class Store extends Model
{
    public const TOKEN_PREFIX = 'rst_';

    protected function casts(): array
    {
        return [
            'webhook_secret' => 'encrypted',
            'notify_customers' => 'boolean',
            'active' => 'boolean',
            'last_used_at' => 'datetime',
        ];
    }

    /** @return HasMany<Shipment, $this> */
    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }

    /**
     * Crea un token nuevo (el anterior deja de funcionar) y lo devuelve en claro una sola vez.
     * También renueva el secreto con el que se firman los avisos al webhook.
     */
    public function issueToken(): string
    {
        $token = self::TOKEN_PREFIX.Str::random(40);
        $this->forceFill([
            'token_hash' => hash('sha256', $token),
            'token_hint' => substr($token, 0, 10),
            'webhook_secret' => Str::random(40),
        ])->save();

        return $token;
    }

    public static function findByToken(string $token): ?self
    {
        return str_starts_with($token, self::TOKEN_PREFIX)
            ? self::query()->where('token_hash', hash('sha256', $token))->where('active', true)->first()
            : null;
    }
}
