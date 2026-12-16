{{-- Una parada de la ruta. Variables: $shipment, $today (fecha local), y opcionalmente $position, $first, $last, $moveRoute --}}
@php($late = $shipment->delivery_date && $shipment->delivery_date->toDateString() < $today->toDateString())
<div class="card mb-2" id="parada-{{ $shipment->tracking_code }}">
    <div class="card-body d-flex gap-2 align-items-start">
        @isset($position)
            <div class="route-number" aria-hidden="true">{{ $position }}</div>
        @endisset
        <a href="{{ $link ?? route('panel.deliveries.show', $shipment) }}" class="flex-grow-1 text-decoration-none text-body min-w-0">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div class="fw-semibold text-truncate">{{ $shipment->customer_name }}</div>
                @include('partials.status', ['shipment' => $shipment])
            </div>
            <div class="small">{{ $shipment->address }}@if ($shipment->city), {{ $shipment->city }}@endif</div>
            <div class="small text-body-secondary">{{ $shipment->tracking_code }}@if ($shipment->collectsOnDelivery()) · <span class="text-warning-emphasis fw-semibold">{{ __('Cobrar :amount', ['amount' => $shipment->codLabel()]) }}</span>@endif</div>
            @if ($shipment->delivery_date)
                <div @class(['small fw-semibold', 'text-danger' => $late])>
                    {{ $shipment->delivery_date->toDateString() === $today->toDateString() ? __('Entregar hoy') : ($late ? __('Atrasado: era para el :date', ['date' => $shipment->delivery_date->translatedFormat('D j M')]) : __('Entregar el :date', ['date' => $shipment->delivery_date->translatedFormat('D j M')])) }}
                </div>
            @endif
            @if ($shipment->attempts > 0 && $shipment->status !== 'delivered')
                <div class="small text-body-secondary">{{ trans_choice(':count intento|:count intentos', $shipment->attempts, ['count' => $shipment->attempts]) }}</div>
            @endif
        </a>
        @isset($moveRoute)
            <div class="d-flex flex-column gap-1">
                <form method="POST" action="{{ route($moveRoute, $shipment) }}">@csrf<input type="hidden" name="direction" value="up">
                    <button type="submit" class="btn btn-sm btn-outline-secondary route-move" @disabled($first) aria-label="{{ __('Subir') }}" title="{{ __('Subir') }}">▲</button></form>
                <form method="POST" action="{{ route($moveRoute, $shipment) }}">@csrf<input type="hidden" name="direction" value="down">
                    <button type="submit" class="btn btn-sm btn-outline-secondary route-move" @disabled($last) aria-label="{{ __('Bajar') }}" title="{{ __('Bajar') }}">▼</button></form>
            </div>
        @endisset
    </div>
</div>
