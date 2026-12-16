<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Un movimiento a favor (o en contra) del transportista, con la tarifa que regía ese día. */
#[Fillable(['user_id', 'day', 'kind', 'shipment_id', 'cash_closing_id', 'expense_id', 'quantity', 'rate', 'amount', 'currency', 'description', 'payout_id', 'created_by'])]
class CourierEarning extends Model
{
    public const KINDS = [
        'delivery' => 'Entrega',
        'failed' => 'Intento fallido',
        'zone_bonus' => 'Extra por zona',
        'size_bonus' => 'Extra por tamaño',
        'kilometers' => 'Kilómetros',
        'expense' => 'Reembolso de gasto',
        'adjustment' => 'Ajuste',
    ];

    protected function casts(): array
    {
        return ['day' => 'date', 'quantity' => 'float', 'rate' => 'float', 'amount' => 'float'];
    }

    /** @return BelongsTo<Shipment, $this> */
    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function kindLabel(): string
    {
        return __(self::KINDS[$this->kind] ?? $this->kind);
    }
}
