<?php

namespace App\Services;

use App\Models\CashClosing;
use App\Models\CourierEarning;
use App\Models\CourierExpense;
use App\Models\DeliveryAttempt;
use App\Models\Rating;
use App\Models\User;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/** Resumen por transportista de un periodo: entregas, kilómetros, pago, gastos, cobros y calificación. */
class ReportService
{
    public function __construct(private readonly Settings $settings) {}

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function couriers(CarbonImmutable $from, CarbonImmutable $to, ?int $courierId = null): Collection
    {
        $tz = $this->settings->timezone();
        $start = CarbonImmutable::parse($from->toDateString(), $tz)->startOfDay()->utc();
        $end = CarbonImmutable::parse($to->toDateString(), $tz)->endOfDay()->utc();
        $days = [$from->toDateString(), $to->toDateString()];

        $couriers = User::query()->where('role', User::ROLE_COURIER)
            ->when($courierId, fn ($query) => $query->whereKey($courierId))
            ->orderByDesc('active')->orderBy('name')->get();
        $ids = $couriers->modelKeys();

        $attempts = DeliveryAttempt::query()->with('shipment:id,cod_amount,currency')->whereIn('courier_id', $ids)
            ->whereBetween('created_at', [$start, $end])->get()->groupBy('courier_id');
        $earnings = CourierEarning::query()->whereIn('user_id', $ids)->whereBetween('day', $days)->get()->groupBy('user_id');
        $kilometers = CashClosing::query()->whereIn('user_id', $ids)->whereBetween('day', $days)
            ->selectRaw('user_id, sum(kilometers) as km')->groupBy('user_id')->pluck('km', 'user_id');
        $expenses = CourierExpense::query()->whereIn('user_id', $ids)->where('status', 'approved')->whereBetween('day', $days)->get()->groupBy('user_id');
        $ratings = Rating::query()->whereIn('courier_id', $ids)->whereBetween('created_at', [$start, $end])
            ->selectRaw('courier_id, avg(stars) as average, count(*) as total')->groupBy('courier_id')->get()->keyBy('courier_id');

        return $couriers->map(function (User $courier) use ($attempts, $earnings, $kilometers, $expenses, $ratings) {
            $mine = $attempts->get($courier->id, collect());
            $delivered = $mine->where('outcome', 'delivered');
            $failed = $mine->where('outcome', 'failed')->count();
            $total = $delivered->count() + $failed;
            $pay = $earnings->get($courier->id, collect());

            return [
                'user' => $courier,
                'delivered' => $delivered->count(),
                'failed' => $failed,
                'success' => $total > 0 ? round($delivered->count() / $total * 100) : null,
                'kilometers' => round((float) ($kilometers[$courier->id] ?? 0), 1),
                'collected' => $this->byCurrency($delivered->where('collected', true), fn ($attempt) => [$attempt->shipment?->currency ?: '', (float) $attempt->shipment?->cod_amount]),
                'earned' => $this->byCurrency($pay->where('kind', '!=', 'expense'), fn ($earning) => [$earning->currency, $earning->amount]),
                'reimbursed' => $this->byCurrency($expenses->get($courier->id, collect()), fn ($expense) => [$expense->currency, $expense->amount]),
                'by_kind' => $pay->groupBy('kind')->map(fn ($group) => round($group->sum('amount'), 2))->all(),
                'rating' => isset($ratings[$courier->id]) ? round((float) $ratings[$courier->id]->average, 1) : null,
                'ratings' => (int) ($ratings[$courier->id]->total ?? 0),
            ];
        });
    }

    /** @return array<string, float> */
    private function byCurrency(Collection $items, callable $pick): array
    {
        $totals = [];
        foreach ($items as $item) {
            [$currency, $amount] = $pick($item);
            $totals[$currency] = round(($totals[$currency] ?? 0) + $amount, 2);
        }

        return $totals;
    }

    /** @param  array<string, float>  $amounts */
    public static function money(array $amounts): string
    {
        return $amounts === [] ? '—' : collect($amounts)->map(fn ($amount, $currency) => trim($currency.' '.number_format($amount, 2)))->join(' · ');
    }
}
