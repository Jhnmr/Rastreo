<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Un gasto que el transportista pagó de su bolsa; aprobado, se le reembolsa en su próximo pago. */
#[Fillable(['user_id', 'day', 'category', 'amount', 'currency', 'description', 'receipt_path', 'status', 'review_note', 'reviewed_by', 'reviewed_at'])]
class CourierExpense extends Model
{
    public const DISK = 'local';

    public const FOLDER = 'expense-receipts';

    public const CATEGORIES = [
        'fuel' => 'Combustible',
        'parking' => 'Parqueo',
        'tolls' => 'Peajes',
        'repair' => 'Reparación',
        'phone' => 'Celular o datos',
        'supplies' => 'Materiales de empaque',
        'other' => 'Otro',
    ];

    public const STATUSES = ['pending' => 'Pendiente', 'approved' => 'Aprobado', 'rejected' => 'Rechazado'];

    /** @var array<string, mixed> */
    protected $attributes = ['status' => 'pending'];

    protected function casts(): array
    {
        return ['day' => 'date', 'amount' => 'float', 'reviewed_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<User, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function categoryLabel(): string
    {
        return __(self::CATEGORIES[$this->category] ?? $this->category);
    }

    public function statusLabel(): string
    {
        return __(self::STATUSES[$this->status] ?? $this->status);
    }
}
