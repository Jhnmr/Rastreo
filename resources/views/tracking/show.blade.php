@extends('layouts.app')

@section('title', __('Seguimiento').' '.$shipment->tracking_code)

@push('head')
    <meta name="robots" content="noindex">
@endpush

@section('content')
@php
    $tz = $settings->timezone();
    $headline = match ($shipment->status) {
        'received' => __('Recibimos tu pedido'),
        'assigned' => __('Tu pedido ya tiene transportista'),
        'on_the_way' => __('¡Tu pedido va en camino!'),
        'failed' => __('No pudimos entregar tu pedido'),
        'returned' => __('Tu pedido regresó a la bodega'),
        'delivered' => __('¡Pedido entregado!'),
        'cancelled' => __('Este envío fue cancelado'),
        default => $shipment->statusLabel(),
    };
    $courierName = $shipment->courier ? \Illuminate\Support\Str::of($shipment->courier->name)->before(' ')->toString() : null;
@endphp
<div style="max-width: 880px; margin: 0 auto">
    <div class="text-center mb-4">
        <p class="small text-body-secondary mb-1">{{ __('Código de seguimiento') }} · <span class="font-monospace">{{ $shipment->tracking_code }}</span></p>
        <h1 class="h3 mb-2">{{ $headline }}</h1>
        @if ($shipment->status === 'on_the_way' && $courierName)
            <p class="mb-0">{{ __(':name lleva tu pedido hacia :city.', ['name' => $courierName, 'city' => $shipment->city ?: $shipment->region]) }}</p>
        @elseif (in_array($shipment->status, ['assigned', 'received'], true) && $shipment->delivery_date)
            <p class="mb-0">{{ __('Entrega programada para el :date.', ['date' => $shipment->delivery_date->translatedFormat('l j \d\e F')]) }}</p>
        @elseif ($shipment->status === 'failed' && $shipment->delivery_date)
            <p class="mb-0">{{ __('Lo intentaremos de nuevo el :date.', ['date' => $shipment->delivery_date->translatedFormat('l j \d\e F')]) }}</p>
        @elseif ($shipment->status === 'failed')
            <p class="mb-0">{{ __('Te contactaremos para coordinar otro intento.') }}</p>
        @elseif ($delivered)
            <p class="mb-0">{{ __('Recibió :name el :date.', ['name' => $delivered->recipient_name, 'date' => $delivered->created_at->setTimezone($tz)->translatedFormat('j \d\e F, H:i')]) }}</p>
        @endif
    </div>

    <div class="card card-body mb-4 py-4">
        <ol class="track-steps" aria-label="{{ __('Estado del pedido') }}">
            @foreach ($steps as $step)
                @if (! $loop->first)
                    <li class="track-arrow" aria-hidden="true"></li>
                @endif
                <li class="track-step is-{{ $step['state'] }}" @if (in_array($step['state'], ['current', 'bad'], true)) aria-current="step" @endif>
                    <span class="track-dot" aria-hidden="true">{{ match ($step['state']) { 'done' => '✓', 'bad' => '!', default => $loop->iteration } }}</span>
                    <span>
                        <span class="track-label d-block fw-semibold">{{ $step['label'] }}</span>
                        @if ($step['at'])
                            <span class="d-block small text-body-secondary">{{ $step['at']->setTimezone($tz)->translatedFormat('j M, H:i') }}</span>
                        @endif
                        @if ($step['detail'])
                            <span class="d-block small">{{ $step['detail'] }}</span>
                        @endif
                    </span>
                </li>
            @endforeach
        </ol>
    </div>

    <div class="row g-4">
        <div class="col-md-7">
            <h2 class="h6">{{ __('Historial') }}</h2>
            <ul class="list-unstyled small mb-0">
                @foreach ($events as $event)
                    <li class="border-start border-2 ps-3 pb-3">
                        <div class="fw-semibold">{{ $event['label'] }}</div>
                        <div class="text-body-secondary">{{ $event['at']->setTimezone($tz)->translatedFormat('j \d\e F, H:i') }}</div>
                        @if ($event['note'])<div>{{ $event['note'] }}</div>@endif
                    </li>
                @endforeach
            </ul>
        </div>
        <div class="col-md-5">
            <div class="card card-body">
                @if ($shipment->store)
                    <p class="small mb-1"><strong>{{ __('Tienda') }}:</strong> {{ $shipment->store->name }}</p>
                @endif
                @if ($shipment->external_reference)
                    <p class="small mb-1"><strong>{{ __('Pedido') }}:</strong> {{ $shipment->external_reference }}</p>
                @endif
                @if ($shipment->city || $shipment->region)
                    <p class="small mb-1"><strong>{{ __('Destino') }}:</strong> {{ collect([$shipment->city, $shipment->region])->filter()->join(', ') }}</p>
                @endif
                <div class="mt-2">
                    @include('partials.whatsapp-button', [
                        'message' => __('Hola, tengo una consulta sobre mi pedido (seguimiento :code).', ['code' => $shipment->tracking_code]),
                        'label' => __('Preguntar por WhatsApp'),
                        'class' => 'btn-sm',
                    ])
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
