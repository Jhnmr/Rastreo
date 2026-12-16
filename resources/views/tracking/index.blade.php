@extends('layouts.app')

@section('title', __('Rastrear mi pedido'))

@section('content')
<div style="max-width: 480px; margin: 0 auto" class="py-md-4">
    <div class="text-center mb-4">
        <h1 class="h3">{{ __('Rastrear mi pedido') }}</h1>
        <p class="text-body-secondary mb-0">{{ __('Escribe el código de seguimiento que te enviamos. Empieza con TRK.') }}</p>
    </div>
    <form method="GET" action="{{ route('tracking.index') }}" class="card card-body">
        <label for="codigo" class="form-label">{{ __('Código de seguimiento') }}</label>
        <input id="codigo" name="codigo" value="{{ $code }}" required maxlength="20" autocomplete="off" autocapitalize="characters"
            placeholder="TRK-XXXXXXXX" @class(['form-control form-control-lg text-uppercase', 'is-invalid' => $notFound])>
        @if ($notFound)
            <div class="invalid-feedback">{{ __('No encontramos ese código. Revisa que esté bien escrito.') }}</div>
        @endif
        <button type="submit" class="btn btn-primary btn-lg mt-3">{{ __('Ver dónde va') }}</button>
    </form>
    <div class="text-center mt-3">
        @include('partials.whatsapp-button', ['message' => __('Hola, quiero saber dónde va mi pedido.'), 'label' => __('Preguntar por WhatsApp')])
    </div>
</div>
@endsection
