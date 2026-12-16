<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** Reclamo del cliente sobre un envío: daño, faltante, no recibido o una devolución. */
#[Fillable([
    'code', 'shipment_id', 'type', 'description', 'photo_path', 'requested', 'amount', 'currency', 'status', 'decision',
    'refund_amount', 'decision_note', 'automatic', 'return_shipment_id', 'courier_charge', 'decided_by', 'decided_at',
    'resolution_note', 'resolved_at',
])]
class Claim extends Model
{
    public const DISK = 'local';

    public const FOLDER = 'claim-photos';

    public const TYPES = [
        'damaged' => 'El paquete llegó dañado',
        'missing_item' => 'Falta un producto',
        'wrong_item' => 'Llegó un producto equivocado',
        'not_received' => 'Dice entregado pero no lo recibí',
        'return_request' => 'Quiero devolver el pedido',
        'other' => 'Otro problema',
    ];

    public const REQUESTS = [
        'refund' => 'Reembolso',
        'replacement' => 'Cambio o reposición',
        'return_pickup' => 'Que lo recojan para devolverlo',
    ];

    public const STATUSES = ['open' => 'En revisión', 'approved' => 'Aprobado', 'rejected' => 'Rechazado', 'resolved' => 'Resuelto'];

    /** @var array<string, mixed> */
    protected $attributes = ['status' => 'open', 'automatic' => false];

    protected function casts(): array
    {
        return [
            'amount' => 'float',
            'refund_amount' => 'float',
            'courier_charge' => 'float',
            'automatic' => 'boolean',
            'decided_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Claim $claim) {
            do {
                $code = 'CLM-'.Str::upper(Str::random(6));
            } while (self::query()->where('code', $code)->exists());
            $claim->code ??= $code;
        });
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    /** @return BelongsTo<Shipment, $this> */
    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    /** @return BelongsTo<Shipment, $this> */
    public function returnShipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class, 'return_shipment_id');
    }

    /** @return BelongsTo<User, $this> */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function typeLabel(): string
    {
        return __(self::TYPES[$this->type] ?? $this->type);
    }

    public function requestedLabel(): string
    {
        return __(self::REQUESTS[$this->requested] ?? $this->requested);
    }

    public function statusLabel(): string
    {
        return __(self::STATUSES[$this->status] ?? $this->status);
    }

    public function decisionLabel(): ?string
    {
        return $this->decision ? __(self::REQUESTS[$this->decision] ?? 'Sin compensación') : null;
    }

    public function isOpen(): bool
    {
        return in_array($this->status, ['open', 'approved'], true);
    }
}
