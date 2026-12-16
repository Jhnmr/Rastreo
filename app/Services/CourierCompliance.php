<?php

namespace App\Services;

use App\Models\CourierDocument;
use App\Models\User;
use App\Support\Settings;
use Carbon\CarbonInterface;

/**
 * Revisa los documentos de un transportista: los que exige su vehículo (licencia, marchamo,
 * RTV, seguro...) deben existir y estar vigentes; el resto solo avisa si vence.
 *
 * Resultado: ok · warning (algo vence pronto o falta un documento opcional) · blocked
 * (falta o venció uno obligatorio; la asignación automática lo salta).
 */
class CourierCompliance
{
    public function __construct(private readonly Settings $settings) {}

    public function warnDays(): int
    {
        return max(0, (int) $this->settings->get('couriers.warn_days', 30));
    }

    /** @return list<string> */
    public function requiredTypes(User $courier): array
    {
        $vehicle = $courier->profile()->vehicle_type;

        return array_values((array) config("rastreo.couriers.required_documents.{$vehicle}", []));
    }

    /**
     * @return array{status: string, items: list<array{type: string, label: string, state: string, required: bool, expires_on: ?CarbonInterface}>}
     */
    public function check(User $courier): array
    {
        $warnDays = $this->warnDays();
        $required = $this->requiredTypes($courier);
        // El documento que cuenta de cada tipo es el que vence más tarde (el más reciente renovado).
        // toBase(): en una colección de Eloquent, except() filtra por id y no por clave.
        $current = $courier->documents->toBase()
            ->sortByDesc(fn (CourierDocument $document) => $document->expires_on?->timestamp ?? PHP_INT_MAX)
            ->unique('type')
            ->keyBy('type');

        $items = [];
        foreach ($required as $type) {
            $document = $current->get($type);
            $items[] = [
                'type' => $type,
                'label' => __(CourierDocument::TYPES[$type] ?? $type),
                'state' => $document ? $document->state($warnDays) : 'missing',
                'required' => true,
                'expires_on' => $document?->expires_on,
            ];
        }
        foreach ($current->except($required) as $type => $document) {
            $items[] = [
                'type' => $type,
                'label' => $document->typeLabel(),
                'state' => $document->state($warnDays),
                'required' => false,
                'expires_on' => $document->expires_on,
            ];
        }

        $status = 'ok';
        foreach ($items as $item) {
            if ($item['required'] && in_array($item['state'], ['missing', 'expired'], true)) {
                $status = 'blocked';
                break;
            }
            if (in_array($item['state'], ['expiring', 'expired'], true)) {
                $status = 'warning';
            }
        }

        return ['status' => $status, 'items' => $items];
    }

    /** Solo lo que hay que atender (faltante, vencido o por vencer). */
    public function problems(User $courier): array
    {
        return array_values(array_filter($this->check($courier)['items'],
            fn ($item) => in_array($item['state'], ['missing', 'expired', 'expiring'], true)));
    }

    public function isBlocked(User $courier): bool
    {
        return $this->check($courier)['status'] === 'blocked';
    }
}
