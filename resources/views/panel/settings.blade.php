@extends('layouts.panel')

@section('title', __('Ajustes'))

@section('content')
@php($proofOptions = ['always' => __('Siempre'), 'cod' => __('Solo si hay que cobrar'), 'never' => __('Opcional')])
<form method="POST" action="{{ route('panel.settings.update') }}" class="card card-body" style="max-width: 720px" novalidate>
    @csrf
    @method('PUT')
    <h2 class="h6">{{ __('Empresa') }}</h2>
    <x-field name="name" :label="__('Nombre que ve el cliente')" :value="$values['name']" maxlength="80" required />
    <div class="row g-2">
        <div class="col-md-6"><x-field name="whatsapp" :label="__('WhatsApp de atención')" :value="$values['whatsapp']" maxlength="30" placeholder="+506 8888 8888" /></div>
        <div class="col-md-6"><x-field name="contact_email" type="email" :label="__('Correo de contacto')" :value="$values['contact_email']" maxlength="255" /></div>
    </div>
    <h2 class="h6 mt-2">{{ __('Prueba de entrega') }}</h2>
    <p class="small text-body-secondary">{{ __('Lo que se pide al transportista al marcar un envío como entregado.') }}</p>
    <div class="row g-2">
        <div class="col-md-4"><x-select name="photo_required" :label="__('Foto del paquete')" :options="$proofOptions" :value="$values['photo_required']" /></div>
        <div class="col-md-4"><x-select name="signature_required" :label="__('Firma de quien recibe')" :options="$proofOptions" :value="$values['signature_required']" /></div>
        <div class="col-md-4"><x-field name="max_attempts" type="number" min="1" max="5" :label="__('Intentos antes de devolver')" :value="$values['max_attempts']" /></div>
    </div>
    <div><button type="submit" class="btn btn-primary">{{ __('Guardar') }}</button></div>
</form>
@endsection
