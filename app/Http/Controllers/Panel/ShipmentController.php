<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\DeliveryAttempt;
use App\Models\Shipment;
use App\Models\User;
use App\Models\Zone;
use App\Services\AssignmentService;
use App\Services\CourierCompliance;
use App\Services\DeliveryService;
use App\Services\ShipmentStatusService;
use App\Services\ZoneResolver;
use App\Support\ActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Envíos para administradores y despachadores: lista, alta a mano, asignación y seguimiento. */
class ShipmentController extends Controller
{
    /** Cambios que se hacen a mano desde el panel; lo demás lo hace el transportista. */
    private const MANUAL_STATUSES = ['returned', 'cancelled'];

    public function index(Request $request, AssignmentService $assignments): View
    {
        $status = array_key_exists((string) $request->query('estado'), Shipment::STATUSES) ? $request->query('estado') : null;
        $search = trim((string) $request->query('q'));
        $courier = $request->integer('transportista') ?: null;
        $zone = $request->query('zona') === 'sin' ? 'sin' : ($request->integer('zona') ?: null);

        $shipments = Shipment::query()
            ->with(['courier:id,name', 'store:id,name', 'zone:id,name,color'])
            ->when($status, fn ($query) => $query->where('status', $status), fn ($query) => $query->orderByRaw('case when status in (?, ?) then 1 else 0 end', ['delivered', 'cancelled']))
            ->when($courier, fn ($query) => $query->where('courier_id', $courier))
            ->when($zone === 'sin', fn ($query) => $query->whereNull('zone_id'))
            ->when(is_int($zone), fn ($query) => $query->where('zone_id', $zone))
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('tracking_code', strtoupper($search))
                ->orWhere('external_reference', $search)
                ->orWhere('customer_phone', 'like', '%'.$this->escapeLike($search).'%')
                ->orWhere('customer_name', 'like', '%'.$this->escapeLike($search).'%')))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('panel.shipments.index', [
            'shipments' => $shipments,
            'status' => $status,
            'search' => $search,
            'courier' => $courier,
            'zone' => $zone,
            'zones' => Zone::query()->orderBy('name')->get(['id', 'name', 'color']),
            'couriers' => $this->couriers(),
            'courierOptions' => $this->courierOptions(),
            'automatic' => $assignments->isAutomatic(),
            'counts' => Shipment::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'unassigned' => Shipment::query()->whereIn('status', ['received', 'returned'])->count(),
        ]);
    }

    public function create(): View
    {
        return view('panel.shipments.create', [
            'courierOptions' => $this->courierOptions(),
            'zoneOptions' => $this->zoneOptions(),
        ]);
    }

    public function store(Request $request, ShipmentStatusService $statuses, AssignmentService $assignments, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate($this->rules() + [
            'courier_id' => ['nullable', 'integer', Rule::in($this->couriers()->modelKeys())],
            'items_text' => ['nullable', 'string', 'max:2000'],
            'delivery_date' => ['nullable', 'date'],
        ]);

        $shipment = DB::transaction(function () use ($data, $request) {
            $shipment = Shipment::query()->create([
                ...collect($data)->except(['courier_id', 'items_text'])->all(),
                'items' => $this->parseItems($data['items_text'] ?? ''),
                'locale' => $data['locale'] ?? config('app.locale'),
                'currency' => isset($data['currency']) ? strtoupper($data['currency']) : null,
            ]);
            $shipment->events()->create(['status' => 'received', 'note' => null, 'user_id' => $request->user()->id]);

            return $shipment;
        });
        if (! empty($data['courier_id'])) {
            $statuses->assign($shipment, User::query()->find($data['courier_id']), $request->user());
            $auto = null;
        } else {
            $auto = $assignments->onCreated($shipment, $request->user());
        }
        $logger->log('shipment.created', "Envío {$shipment->tracking_code} creado a mano", $shipment);

        $message = __('Envío creado. Código: :code', ['code' => $shipment->tracking_code]);
        if ($auto) {
            $message .= ' '.__('Se asignó a :name.', ['name' => $auto->name]);
        }

        return to_route('panel.shipments.show', $shipment)->with('status', $message);
    }

    public function show(Shipment $shipment, DeliveryService $deliveries): View
    {
        return view('panel.shipments.show', [
            'shipment' => $shipment->load(['events.user', 'courier', 'store', 'zone', 'deliveryAttempts.courier']),
            'courierOptions' => $this->courierOptions(),
            'zoneOptions' => $this->zoneOptions(),
            'manualStatuses' => array_values(array_intersect(self::MANUAL_STATUSES, $shipment->allowedTransitions())),
            'maxAttempts' => $deliveries->maxAttempts(),
        ]);
    }

    public function update(Request $request, Shipment $shipment, ShipmentStatusService $statuses, ZoneResolver $zones, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate($this->rules() + [
            'courier_id' => ['nullable', 'integer', Rule::in($this->couriers()->modelKeys())],
            'delivery_date' => ['nullable', 'date'],
        ]);

        $attributes = collect($data)->except(['courier_id'])->all();
        $attributes['locale'] ??= $shipment->locale;
        $attributes['currency'] = isset($attributes['currency']) ? strtoupper($attributes['currency']) : null;
        $shipment->fill($attributes);
        // "Automática": la zona se vuelve a calcular con la ciudad y provincia actuales.
        if (empty($data['zone_id'])) {
            $shipment->zone_id = $zones->resolve($shipment)?->id;
        }
        if ($shipment->isDirty('delivery_date')) {
            $shipment->route_position = null;
        }
        $shipment->save();
        $courier = ! empty($data['courier_id']) ? User::query()->find($data['courier_id']) : null;
        if ((int) $courier?->id !== (int) $shipment->courier_id) {
            $statuses->assign($shipment, $courier, $request->user());
            $logger->log('shipment.assigned', "Envío {$shipment->tracking_code}: ".($courier ? "asignado a {$courier->name}" : 'sin transportista'), $shipment);
        } else {
            $logger->log('shipment.updated', "Envío {$shipment->tracking_code} actualizado", $shipment);
        }

        return to_route('panel.shipments.show', $shipment)->with('status', __('Envío actualizado.'));
    }

    /** Cambios a mano: regresar a bodega o cancelar. */
    public function status(Request $request, Shipment $shipment, ShipmentStatusService $statuses, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(self::MANUAL_STATUSES)],
            'note' => ['nullable', 'string', 'max:500', 'required_if:status,cancelled'],
        ]);

        $statuses->change($shipment, $data['status'], $data['note'] ?? null, $request->user());
        $logger->log('shipment.status', "Envío {$shipment->tracking_code}: {$data['status']}", $shipment);

        return to_route('panel.shipments.show', $shipment)->with('status', __('Envío actualizado.'));
    }

    /** Asigna varios envíos de una vez, a una persona o automáticamente. */
    public function bulkAssign(Request $request, ShipmentStatusService $statuses, AssignmentService $assignments, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate([
            'shipments' => ['required', 'array', 'max:200'],
            'shipments.*' => ['integer'],
            'courier' => ['required', Rule::in(['auto', ...array_map('strval', $this->couriers()->modelKeys())])],
        ], ['shipments.required' => __('Marca al menos un envío.')]);

        $courier = $data['courier'] === 'auto' ? null : User::query()->find((int) $data['courier']);
        $done = 0;
        $skipped = 0;
        foreach (Shipment::query()->whereKey($data['shipments'])->orderBy('id')->get() as $shipment) {
            try {
                if ($courier === null) {
                    $assignments->autoAssign($shipment, $request->user()) ? $done++ : $skipped++;
                } elseif (in_array($shipment->status, ['received', 'returned', ...Shipment::OPEN_FOR_COURIER], true)) {
                    $statuses->assign($shipment, $courier, $request->user());
                    $done++;
                } else {
                    $skipped++;
                }
            } catch (ValidationException) {
                $skipped++;
            }
        }
        $logger->log('shipment.bulk_assigned', "{$done} envíos asignados ".($courier ? "a {$courier->name}" : 'automáticamente'));

        return back()->with('status', $this->assignedMessage($done, $skipped));
    }

    /** Reparte automáticamente todo lo que espera transportista. */
    public function autoAssign(Request $request, AssignmentService $assignments, ActivityLogger $logger): RedirectResponse
    {
        $result = $assignments->assignPending($request->user());
        $logger->log('shipment.auto_assigned', "{$result['assigned']} envíos asignados automáticamente");

        return back()->with('status', $this->assignedMessage($result['assigned'], $result['left']));
    }

    private function assignedMessage(int $done, int $skipped): string
    {
        $message = trans_choice(':count envío asignado.|:count envíos asignados.', $done, ['count' => $done]);
        if ($skipped > 0) {
            $message .= ' '.trans_choice(':count quedó sin asignar: nadie disponible en su zona o ya no se podía.|:count quedaron sin asignar: nadie disponible en su zona o ya no se podían.', $skipped, ['count' => $skipped]);
        }

        return $message;
    }

    /** Foto o firma de una entrega (disco privado). */
    public function file(Shipment $shipment, DeliveryAttempt $attempt, string $kind): StreamedResponse
    {
        $path = $kind === 'firma' ? $attempt->signature_path : $attempt->photo_path;
        abort_unless($attempt->shipment_id === $shipment->id && $path && Storage::disk(DeliveryService::DISK)->exists($path), 404);

        return Storage::disk(DeliveryService::DISK)->response($path, headers: ['Cache-Control' => 'private, max-age=3600']);
    }

    /** @return array<string, list<mixed>> */
    private function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_phone' => ['nullable', 'string', 'max:30'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'locale' => ['nullable', Rule::in(array_keys((array) config('rastreo.locales')))],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:120'],
            'region' => ['nullable', 'string', 'max:120'],
            'address_reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'external_reference' => ['nullable', 'string', 'max:60'],
            'cod_amount' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'currency' => ['nullable', 'string', 'size:3', 'required_with:cod_amount'],
            'zone_id' => ['nullable', 'integer', Rule::exists('zones', 'id')],
            'package_size' => ['nullable', Rule::in(array_keys(Shipment::SIZES))],
        ];
    }

    /** "2 x Camisa" por línea → [{"name": "Camisa", "quantity": 2}]. */
    private function parseItems(string $text): array
    {
        return collect(preg_split('/\R/', $text) ?: [])
            ->map(fn ($line) => trim($line))
            ->filter()
            ->take(50)
            ->map(function ($line) {
                if (preg_match('/^(\d{1,4})\s*[x×*]\s*(.+)$/iu', $line, $match)) {
                    return ['name' => mb_substr(trim($match[2]), 0, 120), 'quantity' => (int) $match[1]];
                }

                return ['name' => mb_substr($line, 0, 120), 'quantity' => 1];
            })
            ->values()
            ->all();
    }

    private function couriers(): Collection
    {
        return User::query()->couriers()->orderBy('name')->get(['id', 'name']);
    }

    /** Transportistas para elegir, con aviso si tienen documentos vencidos o faltantes. */
    private function courierOptions(): array
    {
        $compliance = app(CourierCompliance::class);

        return User::query()->couriers()->with(['courierProfile', 'documents'])->orderBy('name')->get()
            ->mapWithKeys(fn (User $courier) => [$courier->id => $courier->name.($compliance->isBlocked($courier) ? ' · '.__('documentos vencidos o faltantes') : '')])
            ->all();
    }

    private function zoneOptions(): array
    {
        return Zone::query()->where('active', true)->orderBy('name')->pluck('name', 'id')->all();
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
