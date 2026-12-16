@extends('layouts.panel')

@section('title', __('Pagos de :name', ['name' => $courier->name]))

@section('actions')
    <a href="{{ route('panel.reports.index', ['transportista' => $courier->id]) }}" class="btn btn-outline-secondary">{{ __('Reporte') }}</a>
    <a href="{{ route('panel.pay.index') }}" class="btn btn-outline-secondary">{{ __('Volver') }}</a>
@endsection

@section('content')
<div class="row g-4">
    <div class="col-lg-7">@include('panel.pay._statement')</div>
    <div class="col-lg-5">
        <form method="POST" action="{{ route('panel.pay.settle', $courier) }}" class="card card-body mb-3" data-confirm="{{ __('Se registra el pago y los movimientos quedan como pagados. ¿Continuar?') }}" novalidate>
            @csrf
            <h2 class="h6">{{ __('Registrar pago') }}</h2>
            <p class="small text-body-secondary">{{ __('Paga todo lo pendiente hasta la fecha que elijas. Rastreo no mueve dinero: anota el pago que hiciste.') }}</p>
            <x-field name="until" type="date" :label="__('Pagar hasta el')" :value="$today->toDateString()" :max="$today->toDateString()" />
            <div class="row g-2">
                <div class="col-6"><x-field name="method" :label="__('Forma de pago')" maxlength="30" :placeholder="__('SINPE, transferencia...')" /></div>
                <div class="col-6"><x-field name="reference" :label="__('Referencia')" maxlength="80" /></div>
            </div>
            <x-field name="notes" :label="__('Nota (opcional)')" maxlength="500" />
            <div><button type="submit" class="btn btn-primary" @disabled($balance === [])>{{ __('Registrar pago') }}</button></div>
        </form>
        <form method="POST" action="{{ route('panel.pay.adjust', $courier) }}" class="card card-body" novalidate>
            @csrf
            <h2 class="h6">{{ __('Ajuste a mano') }}</h2>
            <p class="small text-body-secondary">{{ __('Un bono, un adelanto o un descuento. Usa un monto negativo para descontar.') }}</p>
            <x-field name="amount" type="number" step="0.01" :label="__('Monto')" />
            <x-field name="description" :label="__('Motivo')" maxlength="255" required />
            <div><button type="submit" class="btn btn-outline-primary">{{ __('Guardar ajuste') }}</button></div>
        </form>
    </div>
</div>
@endsection
