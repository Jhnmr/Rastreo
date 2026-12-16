@extends('layouts.panel')

@section('title', $user->exists ? $user->name : __('Agregar persona'))

@section('actions')
    @if ($user->exists && $user->isCourier())
        <a href="{{ route('panel.couriers.show', $user) }}" class="btn btn-outline-primary">{{ __('Ficha, vehículo y documentos') }}</a>
    @endif
    <a href="{{ route('panel.users.index') }}" class="btn btn-outline-secondary">{{ __('Volver') }}</a>
@endsection

@section('content')
@if (session('password'))
    <div class="alert alert-warning">
        <p class="mb-1 fw-semibold">{{ __('Contraseña para :name (se muestra una sola vez):', ['name' => $user->name]) }}</p>
        <p class="mb-2"><code class="fs-5 user-select-all">{{ session('password') }}</code>
            <button type="button" class="btn btn-sm btn-outline-secondary ms-2" data-copy="{{ session('password') }}" data-copied="{{ __('Copiado') }}">{{ __('Copiar') }}</button></p>
        <p class="small mb-0">{{ __('Entrégasela en persona o por un mensaje privado. Entra en :url con su correo.', ['url' => route('login')]) }}</p>
    </div>
@endif
<form method="POST" action="{{ $user->exists ? route('panel.users.update', $user) : route('panel.users.store') }}" class="card card-body" style="max-width: 640px" novalidate>
    @csrf
    @if ($user->exists) @method('PUT') @endif
    <x-field name="name" :label="__('Nombre')" :value="$user->name" maxlength="120" required />
    <x-field name="email" type="email" :label="__('Correo (para entrar)')" :value="$user->email" maxlength="255" required />
    <x-field name="phone" :label="__('Teléfono')" :value="$user->phone" maxlength="30" />
    <x-select name="role" :label="__('Rol')" :options="collect(\App\Models\User::ROLES)->map(fn ($label) => __($label))" :value="$user->role" />
    <x-select name="locale" :label="__('Idioma del panel')" :options="config('rastreo.locales')" :value="$user->locale" :placeholder="__('El de la empresa')" />
    @if ($user->exists)
        <x-check name="active" :label="__('Activo (puede entrar)')" :checked="$user->active" />
    @endif
    <div><button type="submit" class="btn btn-primary">{{ $user->exists ? __('Guardar') : __('Agregar y crear contraseña') }}</button></div>
</form>
@if ($user->exists)
    <form method="POST" action="{{ route('panel.users.password', $user) }}" class="mt-3" data-confirm="{{ __('La contraseña actual dejará de funcionar. ¿Continuar?') }}">
        @csrf
        <button type="submit" class="btn btn-outline-secondary">{{ __('Crear contraseña nueva') }}</button>
    </form>
@endif
@endsection
