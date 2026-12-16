<?php

namespace App\Services;

use App\Models\DeliveryAttempt;
use App\Models\Shipment;
use App\Models\User;
use App\Support\Settings;
use Carbon\CarbonInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Throwable;

/**
 * Lo que hace el transportista en la puerta del cliente: entregar con prueba
 * (foto, firma y quién recibió) o registrar un intento fallido con su motivo.
 * Fotos y firmas se guardan en el disco privado: solo el personal las ve.
 */
class DeliveryService
{
    public const DISK = 'local';

    public const FOLDER = 'delivery-proofs';

    public function __construct(
        private readonly ShipmentStatusService $statuses,
        private readonly ImageUploader $images,
        private readonly Settings $settings,
        private readonly EarningsService $earnings,
    ) {}

    /** always · cod · never: ¿hace falta esta prueba en este envío? */
    public function requires(string $proof, Shipment $shipment): bool
    {
        $rule = (string) $this->settings->get("delivery.{$proof}_required", 'never');

        return $rule === 'always' || ($rule === 'cod' && $shipment->collectsOnDelivery());
    }

    public function maxAttempts(): int
    {
        return max(1, (int) $this->settings->get('delivery.max_attempts', 3));
    }

    /**
     * @param  array{recipient_name: string, note?: ?string, collected?: bool, latitude?: mixed, longitude?: mixed}  $data
     */
    public function deliver(Shipment $shipment, User $courier, array $data, ?UploadedFile $photo, ?string $signature): DeliveryAttempt
    {
        $this->ensureCan($shipment, 'delivered');

        $errors = [];
        if ($photo === null && $this->requires('photo', $shipment)) {
            $errors['photo'] = __('Toma una foto del paquete entregado.');
        }
        $signatureImage = $this->decodeSignature($signature);
        if ($signatureImage === null && $this->requires('signature', $shipment)) {
            $errors['signature'] = __('Pide al cliente que firme en la pantalla.');
        }
        if ($shipment->collectsOnDelivery() && ! ($data['collected'] ?? false)) {
            $errors['collected'] = __('Confirma que cobraste :amount antes de entregar.', ['amount' => $shipment->codLabel()]);
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $photoPath = $photo ? $this->images->store($photo, self::FOLDER, 1600, self::DISK) : null;
        $signaturePath = null;
        if ($signatureImage !== null) {
            $signaturePath = self::FOLDER.'/'.Str::random(32).'.png';
            Storage::disk(self::DISK)->put($signaturePath, $signatureImage);
        }

        $collected = $shipment->collectsOnDelivery();
        $attempt = $shipment->deliveryAttempts()->create([
            'courier_id' => $courier->id,
            'outcome' => 'delivered',
            'note' => $data['note'] ?? null,
            'recipient_name' => $data['recipient_name'],
            'photo_path' => $photoPath,
            'signature_path' => $signaturePath,
            'collected' => $collected,
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
        ]);

        $note = trim(__('Recibió: :name', ['name' => $data['recipient_name']]).'. '.($data['note'] ?? ''), ' .');
        $this->statuses->change($shipment, 'delivered', $note, $courier, [
            'attempts' => $shipment->attempts + 1,
            'cod_collected' => $shipment->cod_collected || $collected,
        ]);
        $this->earnings->recordAttempt($attempt, $shipment->refresh());
        app(ClaimService::class)->onShipmentDelivered($shipment);

        return $attempt;
    }

    /**
     * Intento fallido. Si ya se llegó al máximo de intentos, el paquete regresa a la bodega.
     *
     * @param  array{reason: string, note?: ?string, latitude?: mixed, longitude?: mixed}  $data
     */
    public function fail(Shipment $shipment, User $courier, array $data, ?UploadedFile $photo, ?CarbonInterface $retryOn): DeliveryAttempt
    {
        $this->ensureCan($shipment, 'failed');
        $photoPath = $photo ? $this->images->store($photo, self::FOLDER, 1600, self::DISK) : null;

        $attempt = $shipment->deliveryAttempts()->create([
            'courier_id' => $courier->id,
            'outcome' => 'failed',
            'reason' => $data['reason'],
            'note' => $data['note'] ?? null,
            'photo_path' => $photoPath,
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
        ]);

        $attempts = $shipment->attempts + 1;
        $returns = $attempts >= $this->maxAttempts();
        $reason = __(DeliveryAttempt::REASONS[$data['reason']] ?? $data['reason']);
        $note = trim($reason.'. '.($data['note'] ?? ''), ' .');

        $this->statuses->change($shipment, 'failed', $note, $courier, [
            'attempts' => $attempts,
            'delivery_date' => $returns ? null : $retryOn?->toDateString(),
        ]);
        if ($returns) {
            $this->statuses->change($shipment, 'returned', __('Se alcanzó el máximo de :count intentos; el paquete regresa a la bodega.', ['count' => $this->maxAttempts()]), $courier);
        }
        $this->earnings->recordAttempt($attempt, $shipment);

        return $attempt;
    }

    private function ensureCan(Shipment $shipment, string $status): void
    {
        if (! $shipment->canMoveTo($status)) {
            throw ValidationException::withMessages(['status' => __('Este envío ya no se puede marcar así.')]);
        }
    }

    /**
     * La firma llega como PNG en base64 desde el recuadro de firma.
     * Se vuelve a dibujar en una imagen nueva para quedarnos solo con los trazos.
     */
    private function decodeSignature(?string $dataUrl): ?string
    {
        if ($dataUrl === null || ! str_starts_with($dataUrl, 'data:image/png;base64,')) {
            return null;
        }
        $binary = base64_decode(substr($dataUrl, 22), true);
        if ($binary === false || strlen($binary) > 512 * 1024 || @getimagesizefromstring($binary) === false) {
            return null;
        }

        try {
            $image = (new ImageManager(new Driver))->decodeBinary($binary);
            $image->scaleDown(900, 400);

            return (string) $image->encodeUsingFileExtension('png');
        } catch (Throwable) {
            return null;
        }
    }
}
