<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Lo que el cliente opina de su entrega: de 1 a 5 estrellas y un comentario opcional. */
#[Fillable(['shipment_id', 'courier_id', 'stars', 'comment'])]
class Rating extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return ['stars' => 'integer', 'created_at' => 'datetime'];
    }

    /** @return BelongsTo<Shipment, $this> */
    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }
}
