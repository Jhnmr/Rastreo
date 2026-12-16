<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Cierre de caja del día de un transportista: lo que cobró y lo que entregó en la oficina. */
#[Fillable(['user_id', 'day', 'expected', 'received', 'deliveries', 'kilometers', 'notes', 'closed_by'])]
class CashClosing extends Model
{
    protected function casts(): array
    {
        return ['day' => 'date', 'expected' => 'array', 'received' => 'array', 'deliveries' => 'integer', 'kilometers' => 'float'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<User, $this> */
    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    /** @return array<string, float> Recibido menos esperado, por moneda (negativo: faltó dinero). */
    public function differences(): array
    {
        $currencies = array_unique([...array_keys($this->expected ?? []), ...array_keys($this->received ?? [])]);
        $result = [];
        foreach ($currencies as $currency) {
            $result[$currency] = round((float) ($this->received[$currency] ?? 0) - (float) ($this->expected[$currency] ?? 0), 2);
        }

        return $result;
    }

    public function isBalanced(): bool
    {
        return collect($this->differences())->every(fn ($difference) => abs($difference) < 0.01);
    }
}
