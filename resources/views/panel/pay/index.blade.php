@extends('layouts.panel')

@section('title', __('Pagos a transportistas'))

@section('actions')
    <a href="{{ route('panel.settings.edit') }}#pago" class="btn btn-outline-secondary">{{ __('Cambiar tarifas') }}</a>
@endsection

@section('content')
@php($money = fn ($amount) => trim($rates['currency'].' '.number_format($amount, 2)))
<div class="card card-body mb-3 small">
    <div class="fw-semibold mb-1">{{ __('Tarifas vigentes') }}</div>
    <div class="d-flex flex-wrap gap-3">
        <span>{{ __('Por entrega: :amount', ['amount' => $money($rates['per_delivery'])]) }}</span>
        <span>{{ __('Por intento fallido: :amount', ['amount' => $money($rates['per_failed'])]) }}</span>
        <span>{{ __('Por kilómetro: :amount', ['amount' => $money($rates['per_km'])]) }}</span>
        <span>{{ __('Extra mediano: :amount', ['amount' => $money($rates['medium'])]) }}</span>
        <span>{{ __('Extra grande: :amount', ['amount' => $money($rates['large'])]) }}</span>
        <span class="text-body-secondary">{{ __('El extra por zona se pone en cada zona.') }}</span>
    </div>
</div>
<div class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>{{ __('Transportista') }}</th><th>{{ __('Pendiente de pago') }}</th><th>{{ __('Último pago') }}</th><th></th></tr></thead>
            <tbody>
                @forelse ($couriers as $courier)
                    @php($rows = $pending->get($courier->id, collect()))
                    <tr @class(['text-body-secondary' => ! $courier->active])>
                        <td>{{ $courier->name }}</td>
                        <td class="fw-semibold">{{ $rows->isEmpty() ? '—' : $rows->map(fn ($row) => $row->currency.' '.number_format((float) $row->total, 2))->join(' · ') }}</td>
                        <td class="small">{{ isset($lastPayouts[$courier->id]) ? \Illuminate\Support\Carbon::parse($lastPayouts[$courier->id])->setTimezone($settings->timezone())->format('d/m/Y') : '—' }}</td>
                        <td class="text-end"><a href="{{ route('panel.pay.show', $courier) }}" class="btn btn-sm btn-outline-primary">{{ __('Ver y pagar') }}</a></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-body-secondary py-4">{{ __('Todavía no hay transportistas en el equipo.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<p class="small text-body-secondary mt-3">{{ __('Cada entrega suma al momento con la tarifa del día; los kilómetros se suman al cerrar la caja y los gastos al aprobarlos.') }}</p>
@endsection
