<?php

namespace App\Models;

use App\Services\ZoneResolver;
use App\Support\TrackingCode;
use Database\Factories\ShipmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Un paquete por entregar: viene de una tienda por la API o se crea a mano en el panel. */
#[Fillable([
    'store_id', 'external_reference', 'tracking_code', 'kind', 'status', 'customer_name', 'customer_phone', 'customer_email', 'locale',
    'address', 'city', 'region', 'zone_id', 'address_reference', 'notes', 'items', 'package_size', 'cod_amount', 'currency', 'cod_collected',
    'courier_id', 'assigned_at', 'delivery_date', 'route_position', 'attempts', 'delivered_at',
])]
class Shipment extends Model
{
    /** @use HasFactory<ShipmentFactory> */
    use HasFactory;

    public const STATUSES = [
        'received' => 'Recibido',
        'assigned' => 'Asignado',
        'on_the_way' => 'En camino',
        'failed' => 'Intento de entrega fallido',
        'returned' => 'Devuelto a la bodega',
        'delivered' => 'Entregado',
        'cancelled' => 'Cancelado',
    ];

    /** Tamaño del paquete; el grande paga más al transportista. */
    public const SIZES = ['small' => 'Pequeño', 'medium' => 'Mediano', 'large' => 'Grande'];

    /** Estados en los que el envío sigue en manos del transportista. */
    public const OPEN_FOR_COURIER = ['assigned', 'on_the_way', 'failed'];

    /** Estados en los que el envío todavía no termina. */
    public const ACTIVE = ['received', 'assigned', 'on_the_way', 'failed', 'returned'];

    /**
     * A qué estados se puede pasar desde cada uno. Entregado y cancelado son finales.
     * Un intento fallido se reintenta (vuelve a "en camino") o el paquete regresa a la bodega;
     * desde ahí se vuelve a asignar.
     */
    public const TRANSITIONS = [
        'received' => ['assigned', 'cancelled'],
        'assigned' => ['received', 'on_the_way', 'delivered', 'cancelled'],
        'on_the_way' => ['delivered', 'failed', 'cancelled'],
        'failed' => ['on_the_way', 'returned', 'cancelled'],
        'returned' => ['assigned', 'cancelled'],
        'delivered' => [],
        'cancelled' => [],
    ];

    /** @var array<string, mixed> */
    protected $attributes = ['kind' => 'delivery', 'package_size' => 'small', 'status' => 'received', 'attempts' => 0, 'cod_collected' => false, 'locale' => 'es'];

    protected function casts(): array
    {
        return [
            'items' => 'array',
            'cod_amount' => 'decimal:2',
            'cod_collected' => 'boolean',
            'assigned_at' => 'datetime',
            'delivery_date' => 'date',
            'attempts' => 'integer',
            'route_position' => 'integer',
            'delivered_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Shipment $shipment) {
            $shipment->tracking_code ??= TrackingCode::generate();
            // La zona sale de la ciudad o la provincia, salvo que se haya elegido a mano.
            app(ZoneResolver::class)->fill($shipment);
        });
    }

    public function getRouteKeyName(): string
    {
        return 'tracking_code';
    }

    /** @return BelongsTo<Store, $this> */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /** @return BelongsTo<User, $this> */
    public function courier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'courier_id');
    }

    /** @return HasMany<Claim, $this> */
    public function claims(): HasMany
    {
        return $this->hasMany(Claim::class)->orderBy('id');
    }

    public function isReturn(): bool
    {
        return $this->kind === 'return';
    }

    /** @return HasOne<Rating, $this> */
    public function rating(): HasOne
    {
        return $this->hasOne(Rating::class);
    }

    public function sizeLabel(): string
    {
        return __(self::SIZES[$this->package_size] ?? $this->package_size);
    }

    /** @return BelongsTo<Zone, $this> */
    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    /** Dirección en una línea, para mapas y la ruta. */
    public function fullAddress(): string
    {
        return implode(', ', array_filter([$this->address, $this->city, $this->region]));
    }

    /** @return HasMany<ShipmentEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(ShipmentEvent::class)->orderBy('id');
    }

    /** @return HasMany<DeliveryAttempt, $this> */
    public function deliveryAttempts(): HasMany
    {
        return $this->hasMany(DeliveryAttempt::class)->orderBy('id');
    }

    public function statusLabel(): string
    {
        return __(self::STATUSES[$this->status] ?? $this->status);
    }

    /** @return list<string> */
    public function allowedTransitions(): array
    {
        return self::TRANSITIONS[$this->status] ?? [];
    }

    public function canMoveTo(string $status): bool
    {
        return in_array($status, $this->allowedTransitions(), true);
    }

    /** ¿Hay que cobrar al entregar? */
    public function collectsOnDelivery(): bool
    {
        return $this->cod_amount !== null && (float) $this->cod_amount > 0 && ! $this->cod_collected;
    }

    public function codLabel(): ?string
    {
        return $this->cod_amount === null ? null : trim(($this->currency ?? '').' '.number_format((float) $this->cod_amount, 2));
    }

    public function trackingUrl(): string
    {
        return route('tracking.show', $this->tracking_code);
    }

    /** Enlace de Google Maps que busca la dirección (sin API ni costo). */
    public function mapUrl(): string
    {
        return 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($this->fullAddress());
    }

    /** Enlace de Waze que busca la dirección. */
    public function wazeUrl(): string
    {
        return 'https://waze.com/ul?navigate=yes&q='.rawurlencode($this->fullAddress());
    }
}
