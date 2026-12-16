<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\CourierLocation;
use App\Models\DeliveryAttempt;
use App\Models\Shipment;
use App\Models\User;
use App\Services\CourierCompliance;
use App\Services\RouteService;
use App\Support\ActivityLogger;
use App\Support\Settings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Mapa y rutas (administradores y despachadores): dónde está cada transportista,
 * cómo va su día y en qué orden lleva sus paradas. Mapa de OpenStreetMap, sin costo.
 */
class DispatchController extends Controller
{
    public function index(Request $request, CourierCompliance $compliance, Settings $settings): View
    {
        $tz = $settings->timezone();
        $day = $this->day($request, $tz);
        $from = $day->copy()->startOfDay()->utc();
        $to = $day->copy()->endOfDay()->utc();
        $isToday = $day->isSameDay(now($tz));
        $selected = $request->integer('transportista') ?: null;

        $couriers = User::query()->couriers()->with(['courierProfile', 'documents', 'zones:id,name,color'])->orderBy('name')->get();
        $open = Shipment::query()->whereIn('courier_id', $couriers->modelKeys())->whereIn('status', Shipment::OPEN_FOR_COURIER)
            ->where(fn ($query) => $query->whereNull('delivery_date')->orWhereDate('delivery_date', '<=', $day->toDateString()))
            ->selectRaw("courier_id, count(*) as total, sum(case when status = 'on_the_way' then 1 else 0 end) as moving")
            ->groupBy('courier_id')->get()->keyBy('courier_id');
        $attempts = DeliveryAttempt::query()->with('shipment:id,tracking_code,customer_name,address,city')
            ->whereBetween('created_at', [$from, $to])->orderBy('id')->get();

        $board = $couriers->map(function (User $courier) use ($open, $attempts, $compliance, $isToday) {
            $mine = $attempts->where('courier_id', $courier->id);
            $profile = $courier->courierProfile;

            return [
                'user' => $courier,
                'pending' => $isToday ? (int) ($open[$courier->id]->total ?? 0) : null,
                'moving' => $isToday ? (int) ($open[$courier->id]->moving ?? 0) : null,
                'delivered' => $mine->where('outcome', 'delivered')->count(),
                'failed' => $mine->where('outcome', 'failed')->count(),
                'located_at' => $profile?->hasLocation() ? $profile->last_located_at : null,
                'documents' => $compliance->check($courier)['status'],
            ];
        });

        $points = $couriers->filter(fn (User $courier) => $courier->courierProfile?->hasLocation())->map(fn (User $courier) => [
            'id' => $courier->id,
            'name' => $courier->name,
            'lat' => $courier->courierProfile->last_latitude,
            'lng' => $courier->courierProfile->last_longitude,
            'accuracy' => $courier->courierProfile->last_accuracy,
            'minutes' => (int) $courier->courierProfile->last_located_at->diffInMinutes(now(), true),
            'ago' => $courier->courierProfile->last_located_at->diffForHumans(),
        ])->values();

        $stops = $attempts->filter(fn (DeliveryAttempt $attempt) => $attempt->latitude !== null)
            ->when($selected, fn ($list) => $list->where('courier_id', $selected))
            ->map(fn (DeliveryAttempt $attempt) => [
                'lat' => (float) $attempt->latitude,
                'lng' => (float) $attempt->longitude,
                'outcome' => $attempt->outcome,
                'label' => $attempt->outcome === 'delivered' ? __('Entregado') : __('Intento fallido'),
                'code' => $attempt->shipment?->tracking_code,
                'customer' => $attempt->shipment?->customer_name,
                'time' => $attempt->created_at?->timezone($tz)->format('H:i'),
                'url' => $attempt->shipment ? route('panel.shipments.show', $attempt->shipment) : null,
            ])->values();

        $trail = $selected ? CourierLocation::query()->where('user_id', $selected)->whereBetween('recorded_at', [$from, $to])
            ->orderBy('recorded_at')->limit(3000)->get(['latitude', 'longitude'])
            ->map(fn (CourierLocation $point) => [$point->latitude, $point->longitude])->values() : collect();

        return view('panel.dispatch.index', [
            'board' => $board,
            'day' => $day,
            'isToday' => $isToday,
            'selected' => $selected,
            'mapData' => [
                'tiles' => (string) config('rastreo.map.tiles'),
                'attribution' => (string) config('rastreo.map.attribution'),
                'center' => (array) config('rastreo.map.center'),
                'zoom' => (int) config('rastreo.map.zoom', 12),
                'couriers' => $selected ? $points->where('id', $selected)->values() : $points,
                'stops' => $stops,
                'trail' => $trail,
            ],
        ]);
    }

    /** La ruta de un transportista, para revisarla u ordenarla desde la oficina. */
    public function route(User $user, RouteService $routes): View
    {
        abort_unless($user->isCourier(), 404);
        $route = $routes->today($user);

        return view('panel.dispatch.route', [
            'courier' => $user,
            'route' => $route,
            'upcoming' => $routes->upcoming($user),
            'mapsUrl' => $routes->mapsUrl($route),
            'toCollect' => $routes->toCollect($route),
        ]);
    }

    public function move(Request $request, Shipment $shipment, RouteService $routes, ActivityLogger $logger): RedirectResponse
    {
        abort_unless($shipment->courier_id !== null, 404);
        $data = $request->validate(['direction' => ['required', 'in:up,down']]);
        $routes->move($shipment, $data['direction']);
        $logger->log('route.reordered', "Ruta de {$shipment->courier->name}: {$shipment->tracking_code} movido", $shipment);

        return to_route('panel.dispatch.route', $shipment->courier)->withFragment('parada-'.$shipment->tracking_code);
    }

    private function day(Request $request, string $tz): Carbon
    {
        $value = (string) $request->query('fecha');
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            try {
                $day = Carbon::createFromFormat('Y-m-d', $value, $tz)->startOfDay();
                if ($day->lte(now($tz)) && $day->gte(now($tz)->subYear())) {
                    return $day;
                }
            } catch (\Throwable) {
                // Fecha inválida: se muestra hoy.
            }
        }

        return now($tz)->startOfDay();
    }
}
