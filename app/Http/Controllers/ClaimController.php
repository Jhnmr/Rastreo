<?php

namespace App\Http\Controllers;

use App\Models\Claim;
use App\Models\Shipment;
use App\Services\ClaimService;
use App\Support\TrackingCode;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Validation\Rule;

/** Reclamos del cliente, desde su enlace de seguimiento (sin cuenta). */
class ClaimController extends Controller
{
    public function show(string $code, ClaimService $claims): View
    {
        $shipment = $this->shipment($code);

        return view('tracking.claim', [
            'shipment' => $shipment,
            'claims' => $shipment->claims()->with('returnShipment:id,tracking_code')->get(),
            'cannot' => $claims->cannotClaimReason($shipment),
            'windowDays' => $claims->windowDays(),
        ]);
    }

    public function store(Request $request, string $code, ClaimService $claims): RedirectResponse
    {
        $shipment = $this->shipment($code);
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(Claim::TYPES))],
            'requested' => ['required_unless:type,return_request', 'nullable', Rule::in(array_keys(Claim::REQUESTS))],
            'description' => ['required', 'string', 'min:10', 'max:1000'],
            'amount' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:12288', 'required_if:type,damaged', 'required_if:type,wrong_item'],
        ]);

        $claim = $claims->open($shipment, [
            'type' => $data['type'],
            'requested' => $data['requested'] ?? 'return_pickup',
            'description' => trim(strip_tags($data['description'])),
            'amount' => isset($data['amount']) ? round((float) $data['amount'], 2) : null,
        ], $request->file('photo'));

        return to_route('tracking.claim', $shipment->tracking_code)->with('status', $claim->status === 'approved'
            ? __('¡Listo! Tu reclamo :code quedó aprobado.', ['code' => $claim->code])
            : __('Recibimos tu reclamo :code. Te escribimos apenas lo revisemos.', ['code' => $claim->code]));
    }

    private function shipment(string $code): Shipment
    {
        $shipment = Shipment::query()->where('tracking_code', TrackingCode::normalize($code))->firstOrFail();
        if (! auth()->check() && array_key_exists($shipment->locale, (array) config('rastreo.locales'))) {
            App::setLocale($shipment->locale);
        }

        return $shipment;
    }
}
