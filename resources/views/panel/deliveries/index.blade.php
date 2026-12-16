@extends('layouts.panel')

@section('title', __('Mis entregas'))

@section('content')
<ul class="nav nav-pills mb-3 gap-1">
    <li class="nav-item"><a href="{{ route('panel.deliveries.index') }}" @class(['nav-link py-1', 'active' => ! $done])>{{ __('Por entregar') }} <span class="badge text-bg-light border">{{ $pendingCount }}</span></a></li>
    <li class="nav-item"><a href="{{ route('panel.deliveries.index', ['ver' => 'terminadas']) }}" @class(['nav-link py-1', 'active' => $done])>{{ __('Terminadas (30 días)') }}</a></li>
</ul>

@forelse ($shipments as $shipment)
    <a href="{{ route('panel.deliveries.show', $shipment) }}" class="card card-body mb-2 text-decoration-none text-body">
        <div class="d-flex justify-content-between align-items-start gap-2">
            <div>
                <div class="fw-semibold">{{ $shipment->customer_name }}</div>
                <div class="small text-body-secondary">{{ $shipment->tracking_code }}@if ($shipment->collectsOnDelivery()) · <span class="text-warning-emphasis fw-semibold">{{ __('Cobrar :amount', ['amount' => $shipment->codLabel()]) }}</span>@endif</div>
                <div class="small mt-1">{{ $shipment->address }}@if ($shipment->city), {{ $shipment->city }}@endif</div>
                @if ($shipment->delivery_date)
                    <div @class(['small mt-1 fw-semibold', 'text-danger' => $shipment->delivery_date->isPast() && ! $shipment->delivery_date->isToday()])>
                        {{ $shipment->delivery_date->isToday() ? __('Entregar hoy') : __('Entregar el :date', ['date' => $shipment->delivery_date->translatedFormat('D j M')]) }}
                    </div>
                @endif
                @if ($shipment->attempts > 0 && $shipment->status !== 'delivered')
                    <div class="small text-body-secondary">{{ trans_choice(':count intento|:count intentos', $shipment->attempts, ['count' => $shipment->attempts]) }}</div>
                @endif
            </div>
            @include('partials.status', ['shipment' => $shipment])
        </div>
    </a>
@empty
    <div class="card card-body text-center text-body-secondary">
        {{ $done ? __('No tienes entregas terminadas en los últimos 30 días.') : __('No tienes entregas pendientes. Cuando te asignen una aparecerá aquí y te llegará un correo.') }}
    </div>
@endforelse
@endsection
