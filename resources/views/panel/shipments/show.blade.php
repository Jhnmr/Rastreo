@extends('layouts.panel')

@section('title', __('Envío').' '.$shipment->tracking_code)

@section('actions')
    <a href="{{ $shipment->trackingUrl() }}" target="_blank" rel="noopener" class="btn btn-outline-secondary">{{ __('Ver como cliente') }}</a>
    <a href="{{ route('panel.shipments.index') }}" class="btn btn-outline-secondary">{{ __('Volver') }}</a>
@endsection

@section('content')
@php
    $tz = $settings->timezone();
    $trackingWhatsapp = \App\Support\WhatsApp::chat($shipment->customer_phone, __('Hola :name, puedes seguir tu pedido aquí: :link', [
        'name' => \Illuminate\Support\Str::of($shipment->customer_name)->before(' '), 'link' => $shipment->trackingUrl(),
    ]));
    $finished = in_array($shipment->status, ['delivered', 'cancelled'], true);
@endphp
<div class="row g-4">
    <div class="col-lg-7">
        <div class="card card-body mb-4">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div>
                    <h2 class="h5 mb-0">{{ $shipment->customer_name }}</h2>
                    <div class="small text-body-secondary">
                        {{ $shipment->store?->name ?? __('Creado a mano') }}@if ($shipment->external_reference) · {{ __('Pedido') }} {{ $shipment->external_reference }}@endif
                        · {{ $shipment->created_at->setTimezone($tz)->format('d/m/Y H:i') }}
                    </div>
                    <div class="small mt-1">{{ $shipment->fullAddress() }}
                        @if ($shipment->zone) · <span class="zone-dot" style="background: {{ $shipment->zone->color }}"></span> {{ $shipment->zone->name }}@else · <span class="text-body-secondary">{{ __('sin zona') }}</span>@endif</div>
                </div>
                @include('partials.status', ['shipment' => $shipment])
            </div>
            <p class="small mb-2">{{ __('Seguimiento') }}: <a href="{{ $shipment->trackingUrl() }}" target="_blank" rel="noopener" class="font-monospace">{{ $shipment->tracking_code }}</a>
                · <button type="button" class="btn btn-link btn-sm p-0 align-baseline" data-copy="{{ $shipment->trackingUrl() }}" data-copied="{{ __('Copiado') }}">{{ __('Copiar enlace') }}</button>
                @if ($trackingWhatsapp) · <a href="{{ $trackingWhatsapp }}" target="_blank" rel="noopener">{{ __('Enviar por WhatsApp') }}</a>@endif</p>
            @if ($shipment->collectsOnDelivery())
                <p class="small mb-2 text-warning-emphasis fw-semibold">{{ __('Cobrar al entregar') }}: {{ $shipment->codLabel() }}</p>
            @elseif ($shipment->cod_collected)
                <p class="small mb-2 text-success">{{ __('Se cobró :amount al entregar.', ['amount' => $shipment->codLabel()]) }}</p>
            @endif
            @if ($shipment->items)
                <ul class="small mb-0">
                    @foreach ($shipment->items as $item)
                        <li>{{ $item['quantity'] ?? 1 }} × {{ $item['name'] ?? '' }}</li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="card card-body mb-4">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h2 class="h6 mb-0">{{ __('Intentos de entrega') }}</h2>
                <span class="badge text-bg-light border">{{ __(':current de :max', ['current' => $shipment->attempts, 'max' => $maxAttempts]) }}</span>
            </div>
            @forelse ($shipment->deliveryAttempts as $attempt)
                <div class="border rounded p-2 mb-2 small">
                    <div class="d-flex justify-content-between gap-2">
                        <span @class(['fw-semibold', 'text-success' => $attempt->delivered(), 'text-danger' => ! $attempt->delivered()])>
                            {{ $attempt->delivered() ? __('Entregado a :name', ['name' => $attempt->recipient_name]) : $attempt->reasonLabel() }}
                        </span>
                        <span class="text-body-secondary">{{ $attempt->created_at->setTimezone($tz)->format('d/m/Y H:i') }}</span>
                    </div>
                    <div class="text-body-secondary">{{ $attempt->courier?->name ?? '—' }}@if ($attempt->collected) · {{ __('cobró al entregar') }}@endif
                        @if ($attempt->latitude !== null) · <a href="https://www.openstreetmap.org/?mlat={{ $attempt->latitude }}&mlon={{ $attempt->longitude }}#map=18/{{ $attempt->latitude }}/{{ $attempt->longitude }}" target="_blank" rel="noopener">{{ __('ver ubicación') }}</a>@endif</div>
                    @if ($attempt->note)<div>{{ $attempt->note }}</div>@endif
                    @if ($attempt->photo_path || $attempt->signature_path)
                        <div class="d-flex gap-2 mt-2">
                            @if ($attempt->photo_path)
                                <a href="{{ route('panel.shipments.file', [$shipment, $attempt, 'foto']) }}" target="_blank" rel="noopener"><img src="{{ route('panel.shipments.file', [$shipment, $attempt, 'foto']) }}" alt="{{ __('Foto de la entrega') }}" class="rounded border" style="height: 72px; width: 96px; object-fit: cover" loading="lazy"></a>
                            @endif
                            @if ($attempt->signature_path)
                                <a href="{{ route('panel.shipments.file', [$shipment, $attempt, 'firma']) }}" target="_blank" rel="noopener"><img src="{{ route('panel.shipments.file', [$shipment, $attempt, 'firma']) }}" alt="{{ __('Firma') }}" class="rounded border bg-white" style="height: 72px; width: 140px; object-fit: contain" loading="lazy"></a>
                            @endif
                        </div>
                    @endif
                </div>
            @empty
                <p class="small text-body-secondary mb-0">{{ __('Todavía no hay intentos de entrega.') }}</p>
            @endforelse
        </div>

        <div class="card card-body">
            <h2 class="h6">{{ __('Historial') }}</h2>
            <ul class="list-unstyled small mb-0">
                @foreach ($shipment->events as $event)
                    <li>{{ $event->created_at->setTimezone($tz)->format('d/m/Y H:i') }} · {{ __(\App\Models\Shipment::STATUSES[$event->status] ?? $event->status) }}
                        @if ($event->user) · {{ $event->user->name }} @endif
                        @if ($event->note) — {{ $event->note }} @endif</li>
                @endforeach
            </ul>
        </div>
    </div>

    <div class="col-lg-5">
        <form method="POST" action="{{ route('panel.shipments.update', $shipment) }}" class="card card-body mb-4" novalidate>
            @csrf
            @method('PUT')
            <h2 class="h6">{{ __('Asignación') }}</h2>
            <x-select name="courier_id" :label="__('Transportista')" :options="$courierOptions" :value="$shipment->courier_id" :placeholder="__('Sin asignar')" :disabled="$finished"
                :help="$shipment->assigned_at ? __('Asignado el :date', ['date' => $shipment->assigned_at->setTimezone($tz)->format('d/m/Y H:i')]) : __('Le llega un correo y lo ve en «Mi ruta».')" />
            <x-field name="delivery_date" type="date" :label="__('Fecha de entrega (opcional)')" :value="$shipment->delivery_date?->toDateString()" :help="__('El transportista y el cliente ven esta fecha.')" />
            <details @if ($errors->hasAny(['customer_name', 'address', 'customer_phone', 'customer_email', 'cod_amount', 'currency'])) open @endif>
                <summary class="small mb-2">{{ __('Editar datos del cliente y dirección') }}</summary>
                @include('panel.shipments._fields', ['shipment' => $shipment])
            </details>
            @if ($finished)
                {{-- Al terminar se conserva el transportista que lo entregó. --}}
                <input type="hidden" name="courier_id" value="{{ $shipment->courier_id }}">
            @endif
            <div class="d-flex flex-wrap gap-2 align-items-center"><button type="submit" class="btn btn-primary">{{ __('Guardar') }}</button>
                @if ($shipment->courier && in_array($shipment->status, \App\Models\Shipment::OPEN_FOR_COURIER, true))
                    <a href="{{ route('panel.dispatch.route', $shipment->courier) }}" class="small">{{ __('Ver la ruta de :name', ['name' => $shipment->courier->name]) }}</a>
                @endif
            </div>
        </form>

        @if ($manualStatuses !== [])
            <form method="POST" action="{{ route('panel.shipments.status', $shipment) }}" class="card card-body" data-confirm="{{ __('¿Seguro? Este cambio se le avisa al cliente.') }}" novalidate>
                @csrf
                @method('PUT')
                <h2 class="h6">{{ __('Cambiar estado') }}</h2>
                <x-select name="status" :label="__('Nuevo estado')" :options="collect($manualStatuses)->mapWithKeys(fn ($key) => [$key => __(\App\Models\Shipment::STATUSES[$key])])" />
                <x-field name="note" :label="__('Motivo (lo verá el cliente)')" maxlength="500" :help="__('Obligatorio para cancelar.')" />
                <div><button type="submit" class="btn btn-outline-danger">{{ __('Aplicar') }}</button></div>
            </form>
        @endif
    </div>
</div>
@endsection
