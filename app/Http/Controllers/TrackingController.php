<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Services\TrackingTimeline;
use App\Support\TrackingCode;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

/**
 * Seguimiento público: el cliente entra con su código (TRK-...) sin iniciar sesión.
 * Es una página ligera, sin mapa, y no muestra datos personales: ni dirección exacta,
 * ni teléfono, ni correo, ni lo que compró.
 */
class TrackingController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        if ($request->filled('codigo')) {
            $code = TrackingCode::normalize((string) $request->query('codigo'));
            if (Shipment::query()->where('tracking_code', $code)->exists()) {
                return to_route('tracking.show', $code);
            }

            return view('tracking.index', ['notFound' => true, 'code' => (string) $request->query('codigo')]);
        }

        return view('tracking.index', ['notFound' => false, 'code' => '']);
    }

    public function show(string $code, TrackingTimeline $timeline): View|RedirectResponse
    {
        $normalized = TrackingCode::normalize($code);
        if ($normalized !== $code) {
            return to_route('tracking.show', $normalized);
        }

        $shipment = Shipment::query()->with(['events', 'courier:id,name', 'rating'])->where('tracking_code', $code)->first();
        if ($shipment === null) {
            return view('tracking.index', ['notFound' => true, 'code' => $code]);
        }

        if (! auth()->check() && array_key_exists($shipment->locale, (array) config('rastreo.locales'))) {
            App::setLocale($shipment->locale);
        }

        return view('tracking.show', [
            'shipment' => $shipment,
            'steps' => $timeline->steps($shipment),
            'events' => $timeline->events($shipment),
            'delivered' => $shipment->status === 'delivered' ? $shipment->deliveryAttempts()->where('outcome', 'delivered')->latest('id')->first() : null,
        ]);
    }
}
