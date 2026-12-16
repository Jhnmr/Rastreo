@extends('layouts.panel')

@section('title', $store->exists ? $store->name : __('Conectar tienda'))

@section('actions')
    <a href="{{ route('panel.stores.index') }}" class="btn btn-outline-secondary">{{ __('Volver') }}</a>
@endsection

@section('content')
@if (session('token'))
    <div class="alert alert-warning">
        <p class="mb-1 fw-semibold">{{ __('Token de la tienda (se muestra una sola vez):') }}</p>
        <p class="mb-2"><code class="user-select-all">{{ session('token') }}</code>
            <button type="button" class="btn btn-sm btn-outline-secondary ms-2" data-copy="{{ session('token') }}" data-copied="{{ __('Copiado') }}">{{ __('Copiar') }}</button></p>
        <p class="small mb-0">{{ __('Pégalo en la configuración de la tienda junto con esta dirección: :url', ['url' => url('/api/v1')]) }}</p>
    </div>
@endif
<div class="row g-4">
    <div class="col-lg-7">
        <form method="POST" action="{{ $store->exists ? route('panel.stores.update', $store) : route('panel.stores.store') }}" class="card card-body" novalidate>
            @csrf
            @if ($store->exists) @method('PUT') @endif
            <x-field name="name" :label="__('Nombre')" :value="$store->name" maxlength="120" required />
            <x-field name="webhook_url" type="url" :label="__('Webhook (opcional)')" :value="$store->webhook_url" maxlength="500" placeholder="https://mitienda.com/api/rastreo"
                :help="__('Dirección de la tienda que recibe cada cambio de estado.')" />
            <input type="hidden" name="notify_customers" value="0">
            <x-check name="notify_customers" :label="__('Rastreo le escribe al cliente por correo en cada cambio')" :checked="$store->notify_customers" />
            <input type="hidden" name="active" value="0">
            <x-check name="active" :label="__('Activa (su token funciona)')" :checked="$store->active" />
            <div><button type="submit" class="btn btn-primary">{{ $store->exists ? __('Guardar') : __('Conectar y crear token') }}</button></div>
        </form>
        @if ($store->exists)
            <form method="POST" action="{{ route('panel.stores.token', $store) }}" class="mt-3" data-confirm="{{ __('El token actual dejará de funcionar y la tienda dejará de mandar envíos hasta que pongas el nuevo. ¿Continuar?') }}">
                @csrf
                <button type="submit" class="btn btn-outline-danger">{{ __('Crear token nuevo') }}</button>
            </form>
        @endif
    </div>
    @if ($store->exists && $store->webhook_secret)
        <div class="col-lg-5">
            <div class="card card-body small">
                <h2 class="h6">{{ __('Secreto del webhook') }}</h2>
                <p>{{ __('Cada aviso lleva la cabecera X-Rastreo-Signature con la firma HMAC-SHA256 del cuerpo. La tienda la comprueba con este secreto:') }}</p>
                <code class="user-select-all text-break">{{ $store->webhook_secret }}</code>
            </div>
        </div>
    @endif
</div>
@endsection
