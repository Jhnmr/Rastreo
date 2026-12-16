@extends('layouts.panel')

@section('title', __('Reclamo').' '.$claim->code)

@section('actions')
    <a href="{{ route('panel.shipments.show', $claim->shipment) }}" class="btn btn-outline-secondary">{{ __('Ver envío') }}</a>
    <a href="{{ route('panel.claims.index') }}" class="btn btn-outline-secondary">{{ __('Volver') }}</a>
@endsection

@section('content')
@php($tz = $settings->timezone())
@php($shipment = $claim->shipment)
@php($proof = $shipment->deliveryAttempts->where('outcome', 'delivered')->last())
<div class="row g-4">
    <div class="col-lg-7">
        <div class="card card-body mb-3">
            <div class="d-flex justify-content-between gap-2 mb-2">
                <h2 class="h5 mb-0">{{ $claim->typeLabel() }}</h2>
                @include('partials.claim-status', ['claim' => $claim])
            </div>
            <p class="small text-body-secondary">{{ $shipment->customer_name }} · {{ $shipment->tracking_code }}@if ($shipment->store) · {{ $shipment->store->name }} {{ $shipment->external_reference }}@endif
                · {{ $claim->created_at->setTimezone($tz)->format('d/m/Y H:i') }}</p>
            <p style="white-space: pre-line">{{ $claim->description }}</p>
            <p class="small mb-0"><strong>{{ __('Pide') }}:</strong> {{ $claim->requestedLabel() }}@if ($claim->amount) · {{ $claim->currency }} {{ number_format($claim->amount, 2) }}@endif</p>
            @if ($claim->photo_path)
                <a href="{{ route('panel.claims.photo', $claim) }}" target="_blank" rel="noopener" class="mt-2"><img src="{{ route('panel.claims.photo', $claim) }}" alt="{{ __('Foto del cliente') }}" class="rounded border" style="max-height: 220px; max-width: 100%"></a>
            @endif
        </div>
        <div class="card card-body small">
            <h2 class="h6">{{ __('La entrega') }}</h2>
            @if ($proof)
                <p class="mb-1">{{ __('Entregó :courier a :name el :date.', ['courier' => $shipment->courier?->name ?? '—', 'name' => $proof->recipient_name, 'date' => $proof->created_at->setTimezone($tz)->format('d/m/Y H:i')]) }}</p>
                <p class="mb-0">{{ $proof->photo_path ? __('Con foto') : __('Sin foto') }} · {{ $proof->signature_path ? __('con firma') : __('sin firma') }}@if ($proof->latitude !== null) · {{ __('con ubicación') }}@endif
                    · <a href="{{ route('panel.shipments.show', $shipment) }}">{{ __('ver la prueba') }}</a></p>
            @else
                <p class="mb-0 text-body-secondary">{{ __('No hay prueba de entrega.') }}</p>
            @endif
        </div>
    </div>
    <div class="col-lg-5">
        @if ($claim->status === 'open')
            <form method="POST" action="{{ route('panel.claims.decide', $claim) }}" class="card card-body" novalidate>
                @csrf @method('PUT')
                <h2 class="h6">{{ __('Decidir') }}</h2>
                <x-select name="decision" :label="__('Solución')" :options="collect(\App\Models\Claim::REQUESTS)->map(fn ($label) => __($label))->put('none', __('Sin compensación'))" :value="$claim->requested" />
                <x-field name="refund_amount" type="number" step="0.01" min="0" :label="__('Monto del reembolso (:currency)', ['currency' => $claim->currency])" :value="$claim->amount" />
                @if ($shipment->courier)
                    <x-field name="courier_charge" type="number" step="0.01" min="0" :label="__('Descontar a :name (opcional)', ['name' => $shipment->courier->name])" :help="__('Solo si fue su responsabilidad. Se le descuenta en su próximo pago.')" />
                @endif
                <x-field name="decision_note" :label="__('Mensaje para el cliente')" maxlength="500" :help="__('Obligatorio al rechazar.')" />
                <div class="d-flex gap-2">
                    <button type="submit" name="action" value="approve" class="btn btn-success">{{ __('Aprobar') }}</button>
                    <button type="submit" name="action" value="reject" class="btn btn-outline-danger">{{ __('Rechazar') }}</button>
                </div>
            </form>
        @else
            <div class="card card-body mb-3 small">
                <h2 class="h6">{{ __('Decisión') }}</h2>
                <p class="mb-1">{{ $claim->decisionLabel() ?? '—' }}@if ($claim->decision === 'refund') · {{ $claim->currency }} {{ number_format((float) $claim->refund_amount, 2) }}@endif</p>
                <p class="mb-1 text-body-secondary">{{ $claim->automatic ? __('Por las reglas automáticas') : ($claim->decider?->name ?? '—') }} · {{ $claim->decided_at?->setTimezone($tz)->format('d/m/Y H:i') }}</p>
                @if ($claim->decision_note)<p class="mb-1">{{ $claim->decision_note }}</p>@endif
                @if ($claim->courier_charge)<p class="mb-1">{{ __('Descontado al transportista: :amount', ['amount' => number_format($claim->courier_charge, 2)]) }}</p>@endif
                @if ($claim->returnShipment)<p class="mb-1">{{ __('Recolección:') }} <a href="{{ route('panel.shipments.show', $claim->returnShipment) }}">{{ $claim->returnShipment->tracking_code }}</a> · {{ $claim->returnShipment->statusLabel() }}</p>@endif
                @if ($claim->resolved_at)<p class="mb-0 text-success">{{ __('Resuelto el :date', ['date' => $claim->resolved_at->setTimezone($tz)->format('d/m/Y')]) }}@if ($claim->resolution_note) · {{ $claim->resolution_note }}@endif</p>@endif
            </div>
            @if ($claim->status === 'approved')
                <form method="POST" action="{{ route('panel.claims.resolve', $claim) }}" class="card card-body" novalidate>
                    @csrf
                    <h2 class="h6">{{ __('Cerrar el reclamo') }}</h2>
                    <p class="small text-body-secondary">{{ __('Cuando ya se pagó el reembolso o se entregó el cambio. Las devoluciones se cierran solas al llegar a la bodega.') }}</p>
                    <x-field name="resolution_note" :label="__('Nota (opcional)')" maxlength="500" :placeholder="__('SINPE enviado, referencia...')" />
                    <div><button type="submit" class="btn btn-primary">{{ __('Marcar como resuelto') }}</button></div>
                </form>
            @endif
        @endif
    </div>
</div>
@endsection
