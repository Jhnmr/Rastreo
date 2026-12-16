<?php

namespace App\Models;

use App\Support\Settings;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Un documento del transportista (licencia, marchamo, RTV, seguro...) con su vencimiento y archivo. */
#[Fillable(['user_id', 'type', 'number', 'expires_on', 'file_path', 'file_name', 'notes', 'uploaded_by'])]
class CourierDocument extends Model
{
    public const DISK = 'local';

    public const FOLDER = 'courier-documents';

    public const TYPES = [
        'license' => 'Licencia de conducir',
        'marchamo' => 'Marchamo',
        'rtv' => 'Revisión técnica (RTV)',
        'insurance' => 'Seguro',
        'vehicle_registration' => 'Título o tarjeta del vehículo',
        'national_id' => 'Documento de identidad',
        'police_record' => 'Hoja de delincuencia',
        'contract' => 'Contrato',
        'other' => 'Otro',
    ];

    protected function casts(): array
    {
        return ['expires_on' => 'date'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<User, $this> */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function typeLabel(): string
    {
        return __(self::TYPES[$this->type] ?? $this->type);
    }

    /** valid · expiring · expired · no_expiry */
    public function state(int $warnDays, ?CarbonInterface $today = null): string
    {
        if ($this->expires_on === null) {
            return 'no_expiry';
        }
        $today ??= app(Settings::class)->today();
        if ($this->expires_on->lt($today)) {
            return 'expired';
        }

        return $this->expires_on->lte($today->copy()->addDays($warnDays)) ? 'expiring' : 'valid';
    }
}
