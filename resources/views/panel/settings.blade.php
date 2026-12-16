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
    <h2 class="h6 mt-2">{{ __('Asignación') }}</h2>
    <x-select name="assignment_mode" :label="__('Cómo se asignan los envíos nuevos')" :options="['manual' => __('A mano: el despachador elige'), 'auto' => __('Automática: al que tenga menos paquetes en la zona')]" :value="$values['assignment_mode']" />
    <input type="hidden" name="require_documents" value="0">
    <x-check name="require_documents" :label="__('La asignación automática salta a quien tenga documentos vencidos o faltantes')" :checked="$values['require_documents']" />
    <h2 class="h6 mt-2">{{ __('Transportistas') }}</h2>
    <div class="row g-2">
        <div class="col-md-4"><x-field name="warn_days" type="number" min="0" max="120" :label="__('Avisar vencimientos con (días)')" :value="$values['warn_days']" /></div>
        <div class="col-md-4"><x-field name="location_interval" type="number" min="30" max="300" :label="__('Ubicación cada (segundos)')" :value="$values['location_interval']" /></div>
        <div class="col-md-4"><x-field name="location_keep_days" type="number" min="1" max="365" :label="__('Guardar recorridos (días)')" :value="$values['location_keep_days']" /></div>
    </div>
    <p class="form-text mt-0">{{ __('La ubicación solo se toma mientras el transportista tiene paquetes en camino y su pantalla de ruta abierta.') }}</p>
    <h2 class="h6 mt-2" id="pago">{{ __('Pago a transportistas') }}</h2>
    <p class="small text-body-secondary">{{ __('Los cambios valen desde ahora; lo ya ganado conserva la tarifa de su día.') }}</p>
    <div class="row g-2">
        <div class="col-md-3"><x-field name="pay_currency" :label="__('Moneda')" :value="$values['pay_currency']" maxlength="3" class="text-uppercase" /></div>
        <div class="col-md-3"><x-field name="per_delivery" type="number" step="0.01" min="0" :label="__('Por entrega')" :value="$values['per_delivery']" /></div>
        <div class="col-md-3"><x-field name="per_failed" type="number" step="0.01" min="0" :label="__('Por intento fallido')" :value="$values['per_failed']" /></div>
        <div class="col-md-3"><x-field name="per_km" type="number" step="0.01" min="0" :label="__('Por kilómetro')" :value="$values['per_km']" /></div>
        <div class="col-md-3"><x-field name="size_medium" type="number" step="0.01" min="0" :label="__('Extra paquete mediano')" :value="$values['size_medium']" /></div>
        <div class="col-md-3"><x-field name="size_large" type="number" step="0.01" min="0" :label="__('Extra paquete grande')" :value="$values['size_large']" /></div>
    </div>
    <h2 class="h6 mt-2" id="reclamos">{{ __('Reclamos y devoluciones') }}</h2>
    <div class="row g-2">
        <div class="col-md-4"><x-field name="claim_window" type="number" min="1" max="90" :label="__('Días para reclamar')" :value="$values['claim_window']" /></div>
        <div class="col-md-8"><x-field name="claim_auto_max" type="number" step="0.01" min="0" :label="__('Reembolso automático hasta')" :value="$values['claim_auto_max']"
            :help="__('Daño, faltante o producto equivocado, con foto y sin reclamos del cliente en 90 días. 0 = siempre lo revisa una persona.')" /></div>
    </div>
    <input type="hidden" name="claim_auto_returns" value="0">
    <x-check name="claim_auto_returns" :label="__('Aprobar solas las devoluciones pedidas a tiempo y programar la recolección')" :checked="$values['claim_auto_returns']" />
    <x-field name="warehouse_address" :label="__('Dirección de la bodega (para las recolecciones)')" :value="$values['warehouse_address']" maxlength="255" />
    <div><button type="submit" class="btn btn-primary">{{ __('Guardar') }}</button></div>
</form>
@endsection
