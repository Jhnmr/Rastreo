<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Support\TrackingCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

/** El cliente califica su entrega desde la página de seguimiento (una vez, solo si ya la recibió). */
class RatingController extends Controller
{
    public function store(Request $request, string $code): RedirectResponse
    {
        $shipment = Shipment::query()->where('tracking_code', TrackingCode::normalize($code))->firstOrFail();
        abort_unless($shipment->status === 'delivered', 404);
        if (! auth()->check() && array_key_exists($shipment->locale, (array) config('rastreo.locales'))) {
            App::setLocale($shipment->locale);
        }

        $data = $request->validate([
            'stars' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:500'],
        ]);
        if ($shipment->rating()->exists()) {
            return to_route('tracking.show', $shipment->tracking_code)->with('status', __('Ya recibimos tu calificación. ¡Gracias!'));
        }
        $shipment->rating()->create([
            'courier_id' => $shipment->courier_id,
            'stars' => (int) $data['stars'],
            'comment' => isset($data['comment']) ? trim(strip_tags($data['comment'])) ?: null : null,
        ]);

        return to_route('tracking.show', $shipment->tracking_code)->with('status', __('¡Gracias por calificar tu entrega!'));
    }
}
