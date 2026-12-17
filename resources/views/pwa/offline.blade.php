@extends('layouts.app')

@section('title', __('Sin conexión'))

@section('content')
<div class="container" style="max-width: 32rem">
    <div class="card shadow-sm text-center p-4">
        <h1 class="h4">{{ __('Sin conexión') }}</h1>
        <p class="text-body-secondary mb-3">{{ __('No hay internet en este momento. Cuando vuelva la señal, recarga la página para seguir.') }}</p>
        <button type="button" class="btn btn-primary" onclick="location.reload()">{{ __('Reintentar') }}</button>
    </div>
</div>
@endsection
