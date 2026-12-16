<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Claim;
use App\Services\ClaimService;
use App\Support\ActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Reclamos y devoluciones (solo administradores): revisar, decidir y cerrar. */
class ClaimController extends Controller
{
    public function index(Request $request): View
    {
        $status = array_key_exists((string) $request->query('estado'), Claim::STATUSES) ? $request->query('estado') : 'open';

        return view('panel.claims.index', [
            'status' => $status,
            'claims' => Claim::query()->with('shipment:id,tracking_code,customer_name,store_id,external_reference')
                ->where('status', $status)->latest('id')->paginate(30)->withQueryString(),
            'counts' => Claim::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function show(Claim $claim): View
    {
        return view('panel.claims.show', [
            'claim' => $claim->load(['shipment.courier', 'shipment.store', 'shipment.deliveryAttempts', 'returnShipment', 'decider']),
        ]);
    }

    public function decide(Request $request, Claim $claim, ClaimService $claims, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:approve,reject'],
            'decision' => ['required_if:action,approve', 'nullable', Rule::in([...array_keys(Claim::REQUESTS), 'none'])],
            'refund_amount' => ['nullable', 'numeric', 'min:0', 'max:9999999', 'required_if:decision,refund'],
            'decision_note' => ['nullable', 'string', 'max:500', 'required_if:action,reject'],
            'courier_charge' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
        ]);

        if ($data['action'] === 'reject') {
            $claims->reject($claim, $data['decision_note'], $request->user());
        } else {
            $claims->approve($claim, $data['decision'], isset($data['refund_amount']) ? (float) $data['refund_amount'] : null,
                $data['decision_note'] ?? null, isset($data['courier_charge']) ? (float) $data['courier_charge'] : null, $request->user());
        }
        $logger->log('claim.decided', "Reclamo {$claim->code}: {$data['action']}", $claim);

        return to_route('panel.claims.show', $claim)->with('status', __('Reclamo actualizado. Avisamos al cliente.'));
    }

    public function resolve(Request $request, Claim $claim, ClaimService $claims, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate(['resolution_note' => ['nullable', 'string', 'max:500']]);
        $claims->resolve($claim, $data['resolution_note'] ?? null, $request->user());
        $logger->log('claim.resolved', "Reclamo {$claim->code} resuelto", $claim);

        return to_route('panel.claims.show', $claim)->with('status', __('Reclamo resuelto. Avisamos al cliente.'));
    }

    public function photo(Claim $claim): StreamedResponse
    {
        abort_unless($claim->photo_path && Storage::disk(Claim::DISK)->exists($claim->photo_path), 404);

        return Storage::disk(Claim::DISK)->response($claim->photo_path, headers: ['Cache-Control' => 'private, max-age=3600']);
    }
}
