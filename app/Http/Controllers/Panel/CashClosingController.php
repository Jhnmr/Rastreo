<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\CashClosing;
use App\Models\User;
use App\Services\EarningsService;
use App\Support\ActivityLogger;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Cierre de caja del día (administradores y despachadores): cuánto cobró cada transportista
 * contra entrega, cuánto entregó en la oficina y la diferencia. Al cerrar se le suman los kilómetros.
 */
class CashClosingController extends Controller
{
    public function index(Request $request, EarningsService $earnings, Settings $settings): View
    {
        $day = $this->day($request, $settings);
        $closings = CashClosing::query()->with('closer:id,name')->whereDate('day', $day->toDateString())->get()->keyBy('user_id');

        $rows = User::query()->where('role', User::ROLE_COURIER)->orderByDesc('active')->orderBy('name')->get()
            ->map(fn (User $courier) => [
                'user' => $courier,
                'closing' => $closings->get($courier->id),
                'totals' => $closings->has($courier->id) ? null : $earnings->dayTotals($courier, $day),
            ])
            ->filter(fn ($row) => $row['user']->active || $row['closing'] || $row['totals']['deliveries'] > 0)
            ->values();

        return view('panel.closings.index', ['day' => $day, 'rows' => $rows, 'currency' => $earnings->currency()]);
    }

    public function store(Request $request, User $user, EarningsService $earnings, Settings $settings, ActivityLogger $logger): RedirectResponse
    {
        abort_unless($user->isCourier(), 404);
        $data = $request->validate([
            'day' => ['required', 'date', 'before_or_equal:'.$settings->today()->toDateString()],
            'received' => ['nullable', 'array', 'max:5'],
            'received.*' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
        $received = collect($data['received'] ?? [])
            ->filter(fn ($amount, $currency) => preg_match('/^[A-Z]{3}$/', (string) $currency) && $amount !== null && $amount !== '')
            ->map(fn ($amount) => (float) $amount)->all();

        $closing = $earnings->closeDay($user, CarbonImmutable::parse($data['day']), $received, $data['notes'] ?? null, $request->user());
        $logger->log('closing.created', "Cierre de caja de {$user->name} del {$data['day']}", $closing);

        return to_route('panel.closings.index', ['fecha' => $data['day']])->with('status', $closing->isBalanced()
            ? __('Caja de :name cerrada sin diferencias.', ['name' => $user->name])
            : __('Caja de :name cerrada con diferencia. Quedó anotado.', ['name' => $user->name]));
    }

    public function destroy(Request $request, CashClosing $closing, EarningsService $earnings, ActivityLogger $logger): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        $day = $closing->day->toDateString();
        $earnings->reopenDay($closing);
        $logger->log('closing.deleted', "Cierre de caja del {$day} borrado");

        return to_route('panel.closings.index', ['fecha' => $day])->with('status', __('Cierre borrado. Puedes hacerlo de nuevo.'));
    }

    private function day(Request $request, Settings $settings): CarbonImmutable
    {
        $value = (string) $request->query('fecha');
        $today = $settings->today();
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) && strtotime($value) !== false) {
            $day = CarbonImmutable::parse($value, $settings->timezone())->startOfDay();
            if ($day->lte($today)) {
                return $day;
            }
        }

        return $today;
    }
}
