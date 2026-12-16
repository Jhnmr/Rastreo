<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Models\User;
use App\Models\Zone;
use App\Support\ActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Zonas de reparto (solo administradores). */
class ZoneController extends Controller
{
    public function index(): View
    {
        return view('panel.zones.index', [
            'zones' => Zone::query()
                ->with('couriers:id,name')
                ->withCount(['shipments as open_count' => fn ($query) => $query->whereIn('status', Shipment::ACTIVE)])
                ->orderByDesc('active')->orderBy('name')->get(),
            'withoutZone' => Shipment::query()->whereIn('status', Shipment::ACTIVE)->whereNull('zone_id')->count(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Zone);
    }

    public function store(Request $request, ActivityLogger $logger): RedirectResponse
    {
        $zone = Zone::query()->create($this->validated($request));
        $zone->couriers()->sync($request->input('couriers', []));
        $assigned = $this->assignOpenShipments($zone);
        $logger->log('zone.created', "Zona {$zone->name} creada", $zone);

        return to_route('panel.zones.index')->with('status', $assigned > 0
            ? trans_choice('Zona guardada. :count envío pendiente quedó en esta zona.|Zona guardada. :count envíos pendientes quedaron en esta zona.', $assigned, ['count' => $assigned])
            : __('Zona guardada.'));
    }

    public function edit(Zone $zone): View
    {
        return $this->form($zone->load('couriers:id'));
    }

    public function update(Request $request, Zone $zone, ActivityLogger $logger): RedirectResponse
    {
        $zone->update($this->validated($request));
        $zone->couriers()->sync($request->input('couriers', []));
        $assigned = $this->assignOpenShipments($zone);
        $logger->log('zone.updated', "Zona {$zone->name} actualizada", $zone);

        return to_route('panel.zones.index')->with('status', $assigned > 0
            ? trans_choice('Zona guardada. :count envío pendiente quedó en esta zona.|Zona guardada. :count envíos pendientes quedaron en esta zona.', $assigned, ['count' => $assigned])
            : __('Zona guardada.'));
    }

    public function destroy(Zone $zone, ActivityLogger $logger): RedirectResponse
    {
        $zone->delete();
        $logger->log('zone.deleted', "Zona {$zone->name} borrada");

        return to_route('panel.zones.index')->with('status', __('Zona borrada. Sus envíos quedaron sin zona.'));
    }

    private function form(Zone $zone): View
    {
        return view('panel.zones.form', [
            'zone' => $zone,
            'couriers' => User::query()->where('role', User::ROLE_COURIER)->orderByDesc('active')->orderBy('name')->get(['id', 'name', 'active']),
        ]);
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'places_text' => ['required', 'string', 'max:5000'],
            'notes' => ['nullable', 'string', 'max:500'],
            'delivery_bonus' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'active' => ['nullable', 'boolean'],
            'couriers' => ['nullable', 'array'],
            'couriers.*' => ['integer', 'exists:users,id'],
        ]);

        $places = collect(preg_split('/[\r\n,;]+/', $data['places_text']) ?: [])
            ->map(fn ($place) => trim($place))->filter()
            ->unique(fn ($place) => Zone::normalize($place))
            ->take(200)->values()->all();

        return [
            'name' => $data['name'],
            'color' => strtolower($data['color']),
            'places' => $places,
            'notes' => $data['notes'] ?? null,
            'delivery_bonus' => round((float) ($data['delivery_bonus'] ?? 0), 2),
            'active' => $request->boolean('active'),
        ];
    }

    /** Los envíos pendientes que no tenían zona y caen en esta, quedan en ella. */
    private function assignOpenShipments(Zone $zone): int
    {
        if (! $zone->active) {
            return 0;
        }
        $ids = Shipment::query()->whereIn('status', Shipment::ACTIVE)->whereNull('zone_id')->get(['id', 'city', 'region'])
            ->filter(fn (Shipment $shipment) => $zone->covers($shipment->city) || $zone->covers($shipment->region))
            ->modelKeys();
        if ($ids !== []) {
            Shipment::query()->whereKey($ids)->update(['zone_id' => $zone->id]);
        }

        return count($ids);
    }
}
