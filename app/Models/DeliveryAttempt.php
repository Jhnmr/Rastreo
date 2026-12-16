<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Un intento de entrega: entregado con su prueba (foto, firma, quién recibió) o fallido con su motivo. */
#[Fillable(['shipment_id', 'courier_id', 'outcome', 'reason', 'note', 'recipient_name', 'photo_path', 'signature_path', 'collected', 'latitude', 'longitude'])]
class DeliveryAttempt extends Model
{
    public const UPDATED_AT = null;

    /** Motivos de una entrega fallida, como los elige el transportista. */
    public const REASONS = [
        'not_home' => 'No había nadie',
        'wrong_address' => 'Dirección incorrecta o incompleta',
        'unreachable' => 'No contesta el teléfono',
        'refused' => 'El cliente no lo quiso recibir',
        'damaged' => 'El paquete se dañó',
        'other' => 'Otro motivo',
    ];

    protected function casts(): array
    {
        return [
            'collected' => 'boolean',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Shipment, $this> */
    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    /** @return BelongsTo<User, $this> */
    public function courier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'courier_id');
    }

    public function delivered(): bool
    {
        return $this->outcome === 'delivered';
    }

    public function reasonLabel(): ?string
    {
        return $this->reason ? __(self::REASONS[$this->reason] ?? $this->reason) : null;
    }
}
