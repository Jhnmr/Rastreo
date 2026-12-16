@extends('layouts.app')

@section('title', __('Entrar'))

@section('content')
<div style="max-width: 420px; margin: 0 auto" class="py-md-4">
    <h1 class="h4 text-center mb-3">{{ __('Entrar al panel') }}</h1>
    <form method="POST" action="{{ route('login.store') }}" class="card card-body" novalidate>
        @csrf
        <x-field name="email" type="email" :label="__('Correo')" required autocomplete="username" autofocus />
        <x-field name="password" type="password" :label="__('Contraseña')" required autocomplete="current-password" />
        <x-check name="remember" :label="__('Mantener la sesión abierta en este dispositivo')" />
        <button type="submit" class="btn btn-primary btn-lg mt-2">{{ __('Entrar') }}</button>
    </form>
    <p class="small text-body-secondary text-center mt-3">{{ __('¿Olvidaste tu contraseña? Pídele al administrador una nueva.') }}</p>
</div>
@endsection
