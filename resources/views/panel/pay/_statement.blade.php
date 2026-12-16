{{-- Estado de cuenta. Variables: $balance, $pendingLines, $payouts, $receiptLinks (bool) --}}
@php($money = fn ($amount, $currency) => trim($currency.' '.number_format((float) $amount, 2)))
<div class="card card-body mb-3">
    <div class="small text-body-secondary">{{ __('Pendiente de pago') }}</div>
    <div class="fs-3 fw-semibold">{{ \App\Services\ReportService::money($balance) }}</div>
</div>
<div class="card mb-3">
    <div class="card-header bg-body fw-semibold">{{ __('Movimientos sin pagar') }}</div>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead><tr><th>{{ __('Fecha') }}</th><th>{{ __('Concepto') }}</th><th>{{ __('Detalle') }}</th><th class="text-end">{{ __('Monto') }}</th></tr></thead>
            <tbody>
                @forelse ($pendingLines as $line)
                    <tr>
                        <td class="small text-nowrap">{{ $line->day->format('d/m/Y') }}</td>
                        <td class="small">{{ $line->kindLabel() }}@if ($line->quantity != 1) · {{ rtrim(rtrim(number_format($line->quantity, 2), '0'), '.') }} × {{ $money($line->rate, '') }}@endif</td>
                        <td class="small text-body-secondary">{{ $line->description }}</td>
                        <td @class(['text-end small text-nowrap', 'text-danger' => $line->amount < 0])>{{ $money($line->amount, $line->currency) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-body-secondary small py-3">{{ __('No hay movimientos pendientes.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="card">
    <div class="card-header bg-body fw-semibold">{{ __('Pagos recibidos') }}</div>
    <ul class="list-group list-group-flush">
        @forelse ($payouts as $payout)
            <li class="list-group-item small d-flex justify-content-between gap-2">
                <span>{{ __('Del :from al :to', ['from' => $payout->period_from->format('d/m/Y'), 'to' => $payout->period_to->format('d/m/Y')]) }}
                    <span class="text-body-secondary">· {{ $payout->paid_at->setTimezone($settings->timezone())->format('d/m/Y') }}@if ($payout->method) · {{ $payout->method }}@endif @if ($payout->reference) · {{ $payout->reference }}@endif</span></span>
                <span class="fw-semibold text-nowrap">{{ $money($payout->total, $payout->currency) }}</span>
            </li>
        @empty
            <li class="list-group-item small text-body-secondary">{{ __('Todavía no hay pagos.') }}</li>
        @endforelse
    </ul>
</div>
