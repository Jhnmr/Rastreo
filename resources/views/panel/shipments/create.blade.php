@extends('layouts.panel')

@section('title', __('Nuevo envío'))

@section('content')
<form method="POST" action="{{ route('panel.shipments.store') }}" class="card card-body" novalidate>
    @csrf
    <p class="small text-body-secondary">{{ __('Para pedidos que no vienen de una tienda conectada (por teléfono, WhatsApp o en persona).') }}</p>
    @include('panel.shipments._fields', ['shipment' => new \App\Models\Shipment])
    <div class="row g-2">
        <div class="col-md-6"><x-field name="items_text" type="textarea" rows="3" :label="__('Qué lleva (una línea por producto)')" :placeholder="__('2 x Camisa azul')" maxlength="2000" /></div>
        <div class="col-md-3"><x-select name="courier_id" :label="__('Transportista')" :options="$courierOptions" :placeholder="$settings->get('assignment.mode') === 'auto' ? __('Automático') : __('Asignar después')" /></div>
        <div class="col-md-3"><x-field name="delivery_date" type="date" :label="__('Fecha de entrega (opcional)')" /></div>
    </div>
    <div><button type="submit" class="btn btn-primary">{{ __('Crear envío') }}</button></div>
</form>
@endsection
