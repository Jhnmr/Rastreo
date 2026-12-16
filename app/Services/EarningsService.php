<?php

namespace App\Services;

use App\Models\CashClosing;
use App\Models\CourierEarning;
use App\Models\CourierExpense;
use App\Models\CourierPayout;
use App\Models\DeliveryAttempt;
use App\Models\Shipment;
use App\Models\User;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Lo que se le paga al transportista. Cada entrega, intento fallido, kilómetro y gasto aprobado
 * queda como un movimiento con la tarifa de ese día; al liquidar se juntan los pendientes en un pago.
 */
class EarningsService
{
    public function __construct(
        private readonly Settings $settings,
        private readonly DistanceService $distances,
    ) {}

    public function currency(): string
    {
        return strtoupper((string) $this->settings->get('pay.currency', 'CRC'));
    }

    public function rate(string $key): float
    {
        return max(0, (float) $this->settings->get("pay.{$key}", 0));
    }

    public function sizeBonus(string $size): float
    {
        return max(0, (float) $this->settings->get("pay.size_bonus.{$size}", 0));
    }

    /** Al entregar o fallar un intento: pago por la entrega y sus extras, o por el intento. */
    public function recordAttempt(DeliveryAttempt $attempt, Shipment $shipment): void
    {
        if ($attempt->courier_id === null) {
            return;
        }
        $day = ($attempt->created_at ?? now())->copy()->timezone($this->settings->timezone())->toDateString();
        $base = ['user_id' => $attempt->courier_id, 'day' => $day, 'shipment_id' => $shipment->id, 'currency' => $this->currency()];
        $lines = [];

        if ($attempt->outcome === 'delivered') {
            $lines[] = ['kind' => 'delivery', 'rate' => $this->rate('per_delivery')];
            $zoneBonus = (float) ($shipment->zone?->delivery_bonus ?? 0);
            if ($zoneBonus > 0) {
                $lines[] = ['kind' => 'zone_bonus', 'rate' => $zoneBonus, 'description' => $shipment->zone->name];
            }
            $sizeBonus = $this->sizeBonus($shipment->package_size ?? 'small');
            if ($sizeBonus > 0) {
                $lines[] = ['kind' => 'size_bonus', 'rate' => $sizeBonus, 'description' => $shipment->sizeLabel()];
            }
        } else {
            $lines[] = ['kind' => 'failed', 'rate' => $this->rate('per_failed')];
        }

        foreach ($lines as $line) {
            if ($line['rate'] <= 0) {
                continue;
            }
            CourierEarning::query()->create($base + [
                'kind' => $line['kind'],
                'quantity' => 1,
                'rate' => $line['rate'],
                'amount' => $line['rate'],
                'description' => $line['description'] ?? $shipment->tracking_code,
            ]);
        }
    }

    /**
     * Lo que cobró contra entrega ese día, por moneda.
     *
     * @return array{expected: array<string, float>, deliveries: int}
     */
    public function dayTotals(User $courier, CarbonInterface $day): array
    {
        $start = CarbonImmutable::parse($day->toDateString(), $this->settings->timezone())->startOfDay();
        $attempts = DeliveryAttempt::query()->with('shipment:id,cod_amount,currency')
            ->where('courier_id', $courier->id)->where('outcome', 'delivered')
            ->whereBetween('created_at', [$start->utc(), $start->endOfDay()->utc()])
            ->get();

        $expected = $attempts->where('collected', true)
            ->groupBy(fn (DeliveryAttempt $attempt) => $attempt->shipment?->currency ?: $this->currency())
            ->map(fn (Collection $group) => round($group->sum(fn (DeliveryAttempt $attempt) => (float) $attempt->shipment?->cod_amount), 2))
            ->all();

        return ['expected' => $expected, 'deliveries' => $attempts->count()];
    }

    /**
     * Cierre de caja: compara lo cobrado con lo que entregó en la oficina y le suma los kilómetros del día.
     *
     * @param  array<string, float>  $received
     */
    public function closeDay(User $courier, CarbonInterface $day, array $received, ?string $notes, User $by): CashClosing
    {
        $date = $day->toDateString();
        if (CashClosing::query()->where('user_id', $courier->id)->whereDate('day', $date)->exists()) {
            throw ValidationException::withMessages(['day' => __('Ese día ya está cerrado. Si hay que corregirlo, borra el cierre y hazlo de nuevo.')]);
        }

        $totals = $this->dayTotals($courier, $day);
        $kilometers = $this->distances->kilometers($courier, CarbonImmutable::parse($date, $this->settings->timezone()));

        return DB::transaction(function () use ($courier, $date, $received, $notes, $by, $totals, $kilometers) {
            $closing = CashClosing::query()->create([
                'user_id' => $courier->id,
                'day' => $date,
                'expected' => $totals['expected'],
                'received' => array_map(fn ($amount) => round((float) $amount, 2), $received),
                'deliveries' => $totals['deliveries'],
                'kilometers' => $kilometers,
                'notes' => $notes,
                'closed_by' => $by->id,
            ]);
            $perKm = $this->rate('per_km');
            if ($kilometers > 0 && $perKm > 0) {
                CourierEarning::query()->create([
                    'user_id' => $courier->id,
                    'day' => $date,
                    'kind' => 'kilometers',
                    'cash_closing_id' => $closing->id,
                    'quantity' => $kilometers,
                    'rate' => $perKm,
                    'amount' => round($kilometers * $perKm, 2),
                    'currency' => $this->currency(),
                    'description' => __(':km km', ['km' => number_format($kilometers, 1)]),
                    'created_by' => $by->id,
                ]);
            }

            return $closing;
        });
    }

    public function reopenDay(CashClosing $closing): void
    {
        if (CourierEarning::query()->where('cash_closing_id', $closing->id)->whereNotNull('payout_id')->exists()) {
            throw ValidationException::withMessages(['day' => __('Los kilómetros de ese día ya se pagaron; no se puede borrar el cierre.')]);
        }
        $closing->delete();
    }

    public function review(CourierExpense $expense, bool $approve, ?string $note, User $by): void
    {
        if ($expense->status !== 'pending') {
            throw ValidationException::withMessages(['status' => __('Este gasto ya fue revisado.')]);
        }
        DB::transaction(function () use ($expense, $approve, $note, $by) {
            $expense->update(['status' => $approve ? 'approved' : 'rejected', 'review_note' => $note, 'reviewed_by' => $by->id, 'reviewed_at' => now()]);
            if ($approve) {
                CourierEarning::query()->create([
                    'user_id' => $expense->user_id,
                    'day' => $expense->day,
                    'kind' => 'expense',
                    'expense_id' => $expense->id,
                    'quantity' => 1,
                    'rate' => $expense->amount,
                    'amount' => $expense->amount,
                    'currency' => $expense->currency,
                    'description' => $expense->categoryLabel(),
                    'created_by' => $by->id,
                ]);
            }
        });
    }

    public function adjust(User $courier, float $amount, string $description, User $by): CourierEarning
    {
        return CourierEarning::query()->create([
            'user_id' => $courier->id,
            'day' => $this->settings->today()->toDateString(),
            'kind' => 'adjustment',
            'quantity' => 1,
            'rate' => $amount,
            'amount' => round($amount, 2),
            'currency' => $this->currency(),
            'description' => $description,
            'created_by' => $by->id,
        ]);
    }

    /** @return array<string, float> Lo pendiente de pagar, por moneda. */
    public function balance(User $courier, ?string $until = null): array
    {
        return CourierEarning::query()->where('user_id', $courier->id)->whereNull('payout_id')
            ->when($until, fn ($query) => $query->whereDate('day', '<=', $until))
            ->selectRaw('currency, sum(amount) as total')->groupBy('currency')
            ->pluck('total', 'currency')->map(fn ($total) => round((float) $total, 2))->all();
    }

    /**
     * Liquida lo pendiente hasta una fecha: un pago por moneda.
     *
     * @return Collection<int, CourierPayout>
     */
    public function settle(User $courier, string $until, ?string $method, ?string $reference, ?string $notes, User $by): Collection
    {
        return DB::transaction(function () use ($courier, $until, $method, $reference, $notes, $by) {
            $pending = CourierEarning::query()->where('user_id', $courier->id)->whereNull('payout_id')
                ->whereDate('day', '<=', $until)->lockForUpdate()->get();
            if ($pending->isEmpty()) {
                throw ValidationException::withMessages(['until' => __('No hay nada pendiente de pagar hasta esa fecha.')]);
            }

            return $pending->groupBy('currency')->map(function (Collection $earnings, string $currency) use ($courier, $until, $method, $reference, $notes, $by) {
                $payout = CourierPayout::query()->create([
                    'user_id' => $courier->id,
                    'period_from' => $earnings->min('day'),
                    'period_to' => $until,
                    'total' => round($earnings->sum('amount'), 2),
                    'currency' => $currency,
                    'method' => $method,
                    'reference' => $reference,
                    'notes' => $notes,
                    'paid_by' => $by->id,
                    'paid_at' => now(),
                ]);
                CourierEarning::query()->whereKey($earnings->modelKeys())->update(['payout_id' => $payout->id]);

                return $payout;
            })->values();
        });
    }
}
