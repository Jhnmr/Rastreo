<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Una liquidación: lo que se le pagó al transportista por los movimientos de un periodo. */
#[Fillable(['user_id', 'period_from', 'period_to', 'total', 'currency', 'method', 'reference', 'notes', 'paid_by', 'paid_at'])]
class CourierPayout extends Model
{
    protected function casts(): array
    {
        return ['period_from' => 'date', 'period_to' => 'date', 'total' => 'float', 'paid_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<User, $this> */
    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    /** @return HasMany<CourierEarning, $this> */
    public function earnings(): HasMany
    {
        return $this->hasMany(CourierEarning::class, 'payout_id');
    }
}
