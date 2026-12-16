@extends('layouts.app')

@section('title', __('Reclamo').' '.$shipment->tracking_code)

@section('content')
<div class="mx-auto" style="max-width: 640px">
    <p class="small mb-2"><a href="{{ route('tracking.show', $shipment->tracking_code) }}">← {{ __('Volver al seguimiento') }}</a></p>
    <h1 class="h4">{{ __('Reclamos y devoluciones') }}</h1>
    <p class="text-body-secondary small">{{ __('Pedido :code', ['code' => $shipment->tracking_code]) }}@if ($shipment->external_reference) · {{ $shipment->external_reference }}@endif</p>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    @foreach ($claims as $claim)
        <div class="card card-body mb-3">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <span class="fw-semibold">{{ $claim->code }} · {{ $claim->typeLabel() }}</span>
                @include('partials.claim-status', ['claim' => $claim])
            </div>
            <p class="small text-body-secondary mb-1">{{ $claim->created_at->setTimezone($settings->timezone())->translatedFormat('j \d\e F, H:i') }}</p>
            @if ($claim->status === 'approved' || $claim->status === 'resolved')
                <p class="small mb-1">{{ __('Solución: :decision', ['decision' => $claim->decisionLabel()]) }}@if ($claim->decision === 'refund') · {{ trim($claim->currency.' '.number_format((float) $claim->refund_amount, 2)) }}@endif</p>
            @endif
            @if ($claim->returnShipment)
                <p class="small mb-1">{{ __('Sigue la recolección:') }} <a href="{{ route('tracking.show', $claim->returnShipment->tracking_code) }}">{{ $claim->returnShipment->tracking_code }}</a></p>
            @endif
            @if ($claim->decision_note)<p class="small mb-0">{{ $claim->decision_note }}</p>@endif
        </div>
    @endforeach

    @if ($cannot)
        @if ($claims->isEmpty())<div class="alert alert-light border">{{ $cannot }}</div>@endif
    @else
        <form method="POST" action="{{ route('tracking.claim.store', $shipment->tracking_code) }}" enctype="multipart/form-data" class="card card-body" novalidate data-claim-form>
            @csrf
            <h2 class="h6">{{ __('Cuéntanos qué pasó') }}</h2>
            <p class="small text-body-secondary">{{ __('Tienes :days días desde la entrega. Algunos casos se aprueban al instante.', ['days' => $windowDays]) }} <a href="{{ route('help.customer') }}#reclamos">{{ __('Cómo funciona') }}</a></p>
            <x-select name="type" :label="__('Problema')" :options="collect(\App\Models\Claim::TYPES)->map(fn ($label) => __($label))" />
            <div data-claim-request>
                <x-select name="requested" :label="__('¿Qué te gustaría?')" :options="collect(\App\Models\Claim::REQUESTS)->map(fn ($label) => __($label))" />
            </div>
            <x-field name="description" type="textarea" rows="3" :label="__('Detalle')" maxlength="1000" required :help="__('Qué llegó mal, qué falta o qué pasó.')" />
            <x-field name="amount" type="number" step="0.01" min="0" :label="__('Monto a reembolsar (:currency), si lo sabes', ['currency' => $shipment->currency ?: $settings->get('pay.currency')])" />
            <x-field name="photo" type="file" accept="image/*" :label="__('Foto')" :help="__('Obligatoria si llegó dañado o equivocado. Ayuda a aprobarlo más rápido.')" />
            <div><button type="submit" class="btn btn-primary">{{ __('Enviar reclamo') }}</button></div>
        </form>
    @endif
</div>
@endsection
