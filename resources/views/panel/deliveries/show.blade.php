@extends('layouts.panel')

@section('title', __('Entrega').' '.$shipment->tracking_code)

@section('actions')
    <a href="{{ route('panel.deliveries.index') }}" class="btn btn-outline-secondary">{{ __('Volver') }}</a>
@endsection

@section('content')
@php
    $tz = $settings->timezone();
    $quickMessages = \App\Support\WhatsApp::courierMessages($shipment, auth()->user()->name, (string) $settings->get('name'));
    $owes = $shipment->collectsOnDelivery();
    $canGo = $shipment->canMoveTo('on_the_way');
    $canDeliver = $shipment->canMoveTo('delivered');
    $canFail = $shipment->canMoveTo('failed');
    $openForm = old('_form');
@endphp
<div class="row g-3">
    <div class="col-lg-7">
        <div class="card card-body">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <h2 class="h5 mb-0">{{ $shipment->customer_name }}</h2>
                @include('partials.status', ['shipment' => $shipment])
            </div>
            <p class="mb-1">{{ collect([$shipment->address, $shipment->city, $shipment->region])->filter()->join(', ') }}</p>
            @if ($shipment->address_reference)
                <p class="small text-body-secondary mb-2">{{ $shipment->address_reference }}</p>
            @endif
            @if ($shipment->delivery_date)
                <p class="small mb-2"><strong>{{ __('Entregar el') }}:</strong> {{ $shipment->delivery_date->translatedFormat('l j \d\e F') }}</p>
            @endif
            @if ($shipment->notes)
                <p class="small mb-2" style="white-space: pre-line"><strong>{{ __('Notas') }}:</strong> {{ $shipment->notes }}</p>
            @endif
            <div class="d-grid d-sm-flex gap-2 mt-2">
                <a href="{{ $shipment->wazeUrl() }}" target="_blank" rel="noopener" class="btn btn-primary">Waze</a>
                <a href="{{ $shipment->mapUrl() }}" target="_blank" rel="noopener" class="btn btn-outline-primary">Google Maps</a>
                @if ($shipment->customer_phone)
                    <a href="tel:{{ preg_replace('/[^\d+]/', '', $shipment->customer_phone) }}" class="btn btn-outline-secondary">{{ __('Llamar') }}</a>
                @endif
            </div>
            @if ($quickMessages !== [])
                <div class="mt-3">
                    <div class="small text-body-secondary mb-1">{{ __('Avisar por WhatsApp (el mensaje ya va escrito):') }}</div>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach ($quickMessages as $label => $link)
                            <a href="{{ $link }}" target="_blank" rel="noopener" class="btn btn-sm btn-whatsapp">{{ $label }}</a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        @if ($shipment->items)
            <div class="card card-body mt-3">
                <h2 class="h6">{{ __('Qué llevas') }}</h2>
                <ul class="list-unstyled small mb-0">
                    @foreach ($shipment->items as $item)
                        <li>{{ $item['quantity'] ?? 1 }} × {{ $item['name'] ?? '' }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($shipment->deliveryAttempts->isNotEmpty())
            <div class="card card-body mt-3">
                <h2 class="h6">{{ __('Intentos anteriores') }}</h2>
                <ul class="list-unstyled small mb-0">
                    @foreach ($shipment->deliveryAttempts as $attempt)
                        <li class="mb-1">{{ $attempt->created_at->setTimezone($tz)->format('d/m H:i') }} ·
                            @if ($attempt->delivered())
                                <span class="text-success">{{ __('Entregado a :name', ['name' => $attempt->recipient_name]) }}</span>
                            @else
                                <span class="text-danger">{{ $attempt->reasonLabel() }}</span>
                            @endif
                            @if ($attempt->note) — {{ $attempt->note }} @endif</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

    <div class="col-lg-5">
        <div @class(['card card-body', 'border-warning' => $owes])>
            <h2 class="h6">{{ __('Cobro') }}</h2>
            @if ($owes)
                <p class="mb-0">{{ __('Cobrar al entregar') }}: <strong class="fs-5">{{ $shipment->codLabel() }}</strong></p>
            @else
                <p class="mb-0 text-success fw-semibold">{{ __('No hay que cobrar nada.') }}</p>
            @endif
        </div>

        @if ($canGo)
            <form method="POST" action="{{ route('panel.deliveries.update', $shipment) }}" class="card card-body mt-3">
                @csrf
                @method('PUT')
                <input type="hidden" name="status" value="on_the_way">
                @if ($shipment->status === 'failed')
                    <p class="small mb-2">{{ __('Intento :current de :max. Cuando vuelvas a salir, márcalo en camino.', ['current' => $shipment->attempts + 1, 'max' => $maxAttempts]) }}</p>
                @endif
                <button type="submit" class="btn btn-primary btn-lg">{{ $shipment->status === 'failed' ? __('Reintentar: voy en camino') : __('Voy en camino') }}</button>
            </form>
        @endif

        @if ($canDeliver)
            <details class="card mt-3" @if ($openForm !== 'fail' && $shipment->status === 'on_the_way') open @endif>
                <summary class="card-header fw-semibold">{{ __('Entregar') }}</summary>
                <form method="POST" action="{{ route('panel.deliveries.deliver', $shipment) }}" enctype="multipart/form-data" class="card-body" data-geolocate novalidate>
                    @csrf
                    <input type="hidden" name="_form" value="deliver">
                    <input type="hidden" name="latitude" data-latitude>
                    <input type="hidden" name="longitude" data-longitude>
                    <x-field name="recipient_name" :label="__('¿Quién recibe?')" :value="$shipment->customer_name" maxlength="120" required autocomplete="off" />
                    <div class="mb-3">
                        <label for="photo" class="form-label">{{ __('Foto del paquete entregado') }} @unless ($needsPhoto)<span class="text-body-secondary">({{ __('opcional') }})</span>@endunless</label>
                        <input type="file" id="photo" name="photo" accept="image/*" capture="environment" @required($needsPhoto) @class(['form-control', 'is-invalid' => $errors->has('photo')])>
                        @error('photo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3" data-signature>
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="form-label mb-0">{{ __('Firma de quien recibe') }} @unless ($needsSignature)<span class="text-body-secondary">({{ __('opcional') }})</span>@endunless</span>
                            <button type="button" class="btn btn-sm btn-link p-0" data-signature-clear>{{ __('Borrar firma') }}</button>
                        </div>
                        <canvas class="signature-pad" aria-label="{{ __('Recuadro para firmar con el dedo') }}" data-signature-pad></canvas>
                        <input type="hidden" name="signature" data-signature-input @if ($needsSignature) data-required @endif>
                        <div class="text-danger small mt-1" data-signature-error @unless ($errors->has('signature')) hidden @endunless>{{ $errors->first('signature') ?: __('Pide al cliente que firme en la pantalla.') }}</div>
                    </div>
                    <x-field name="note" :label="__('Nota (opcional)')" maxlength="500" :placeholder="__('Ej.: lo recibió el guarda del condominio')" />
                    @if ($owes)
                        <x-check name="collected" :label="__('Cobré :amount', ['amount' => $shipment->codLabel()])" required />
                    @endif
                    <div class="d-grid"><button type="submit" class="btn btn-success btn-lg">{{ __('Confirmar entrega') }}</button></div>
                </form>
            </details>
        @endif

        @if ($canFail)
            <details class="card mt-3" @if ($openForm === 'fail') open @endif>
                <summary class="card-header fw-semibold text-danger">{{ __('No se pudo entregar') }}</summary>
                <form method="POST" action="{{ route('panel.deliveries.fail', $shipment) }}" enctype="multipart/form-data" class="card-body" data-geolocate novalidate>
                    @csrf
                    <input type="hidden" name="_form" value="fail">
                    <input type="hidden" name="latitude" data-latitude>
                    <input type="hidden" name="longitude" data-longitude>
                    <fieldset class="mb-3">
                        <legend class="form-label fs-6">{{ __('¿Qué pasó?') }}</legend>
                        @foreach ($reasons as $key => $label)
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="reason" id="reason-{{ $key }}" value="{{ $key }}" @checked(old('reason') === $key) required>
                                <label class="form-check-label" for="reason-{{ $key }}">{{ __($label) }}</label>
                            </div>
                        @endforeach
                        @error('reason')<div class="text-danger small">{{ $message }}</div>@enderror
                    </fieldset>
                    <x-field name="note" id="fail-note" :label="__('Detalle (lo verá el cliente)')" maxlength="500" />
                    <x-field name="retry_on" type="date" :label="__('Reprogramar para (opcional)')" :min="now($tz)->toDateString()" />
                    <div class="mb-3">
                        <label for="fail-photo" class="form-label">{{ __('Foto del lugar (opcional)') }}</label>
                        <input type="file" id="fail-photo" name="photo" accept="image/*" capture="environment" class="form-control">
                    </div>
                    <p class="small text-body-secondary">{{ __('Este será el intento :current de :max. Al llegar al máximo, el paquete regresa a la bodega.', ['current' => $shipment->attempts + 1, 'max' => $maxAttempts]) }}</p>
                    <div class="d-grid"><button type="submit" class="btn btn-outline-danger btn-lg">{{ __('Registrar intento fallido') }}</button></div>
                </form>
            </details>
        @endif
    </div>
</div>
@endsection
