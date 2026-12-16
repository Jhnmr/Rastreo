<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\CourierEarning;
use App\Models\CourierPayout;
use App\Models\User;
use App\Services\EarningsService;
use App\Support\ActivityLogger;
use App\Support\Settings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Pagos a transportistas (solo administradores): saldo pendiente de cada uno, su estado de cuenta,
 * ajustes a mano y liquidaciones. El transportista ve lo suyo en "Mis pagos".
 */
class PayController extends Controller
{
    public function index(EarningsService $earnings): View
    {
        $pending = CourierEarning::query()->whereNull('payout_id')
            ->selectRaw('user_id, currency, sum(amount) as total, count(*) as lines')->groupBy('user_id', 'currency')->get()->groupBy('user_id');
        $lastPayouts = CourierPayout::query()->selectRaw('user_id, max(paid_at) as paid_at')->groupBy('user_id')->pluck('paid_at', 'user_id');

        return view('panel.pay.index', [
            'couriers' => User::query()->where('role', User::ROLE_COURIER)->orderByDesc('active')->orderBy('name')->get(),
            'pending' => $pending,
            'lastPayouts' => $lastPayouts,
            'rates' => [
                'currency' => $earnings->currency(),
                'per_delivery' => $earnings->rate('per_delivery'),
                'per_failed' => $earnings->rate('per_failed'),
                'per_km' => $earnings->rate('per_km'),
                'medium' => $earnings->sizeBonus('medium'),
                'large' => $earnings->sizeBonus('large'),
            ],
        ]);
    }

    public function show(User $user, EarningsService $earnings, Settings $settings): View
    {
        abort_unless($user->isCourier(), 404);

        return view('panel.pay.show', $this->statement($user, $earnings) + ['today' => $settings->today()]);
    }

    /** "Mis pagos": el mismo estado de cuenta, para el transportista. */
    public function mine(Request $request, EarningsService $earnings): View
    {
        $user = $request->user();
        $ratings = $user->ratings();

        return view('panel.pay.mine', $this->statement($user, $earnings) + [
            'rating' => round((float) $ratings->avg('stars'), 1),
            'ratingCount' => $user->ratings()->count(),
            'comments' => $user->ratings()->whereNotNull('comment')->latest('id')->limit(5)->get(),
        ]);
    }

    public function adjust(Request $request, User $user, EarningsService $earnings, ActivityLogger $logger): RedirectResponse
    {
        abort_unless($user->isCourier(), 404);
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'not_in:0', 'between:-9999999,9999999'],
            'description' => ['required', 'string', 'max:255'],
        ]);
        $earnings->adjust($user, (float) $data['amount'], $data['description'], $request->user());
        $logger->log('pay.adjusted', "Ajuste de {$data['amount']} a {$user->name}: {$data['description']}", $user);

        return to_route('panel.pay.show', $user)->with('status', __('Ajuste guardado.'));
    }

    public function settle(Request $request, User $user, EarningsService $earnings, Settings $settings, ActivityLogger $logger): RedirectResponse
    {
        abort_unless($user->isCourier(), 404);
        $data = $request->validate([
            'until' => ['required', 'date', 'before_or_equal:'.$settings->today()->toDateString()],
            'method' => ['nullable', 'string', 'max:30'],
            'reference' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
        $payouts = $earnings->settle($user, $data['until'], $data['method'] ?? null, $data['reference'] ?? null, $data['notes'] ?? null, $request->user());
        $summary = $payouts->map(fn (CourierPayout $payout) => $payout->currency.' '.number_format($payout->total, 2))->join(' · ');
        $logger->log('pay.settled', "Pago a {$user->name} hasta el {$data['until']}: {$summary}", $user);

        return to_route('panel.pay.show', $user)->with('status', __('Pago registrado: :amount.', ['amount' => $summary]));
    }

    /** @return array<string, mixed> */
    private function statement(User $user, EarningsService $earnings): array
    {
        return [
            'courier' => $user,
            'balance' => $earnings->balance($user),
            'pendingLines' => $user->earnings()->with('shipment:id,tracking_code')->whereNull('payout_id')->orderByDesc('day')->orderByDesc('id')->limit(300)->get(),
            'payouts' => CourierPayout::query()->with('payer:id,name')->where('user_id', $user->id)->latest('paid_at')->limit(24)->get(),
        ];
    }
}
