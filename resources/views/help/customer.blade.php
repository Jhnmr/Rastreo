@extends('layouts.app')

@section('title', __('Ayuda'))

@section('content')
@php($whatsapp = \App\Support\WhatsApp::chat($settings->get('whatsapp'), __('Hola, necesito ayuda con mi pedido.')))
<div class="mx-auto help-body" style="max-width: 760px">
    <h1 class="h3">{{ __('Ayuda') }}</h1>
    <p class="text-body-secondary">{{ __('Todo lo que necesitas saber sobre tu entrega.') }}</p>
    <nav class="d-flex flex-wrap gap-2 mb-4 small">
        <a href="#seguimiento" class="btn btn-sm btn-outline-secondary">{{ __('Seguir mi pedido') }}</a>
        <a href="#entrega" class="btn btn-sm btn-outline-secondary">{{ __('El día de la entrega') }}</a>
        <a href="#reclamos" class="btn btn-sm btn-outline-secondary">{{ __('Reclamos y devoluciones') }}</a>
        <a href="#reembolsos" class="btn btn-sm btn-outline-secondary">{{ __('Reembolsos') }}</a>
    </nav>

    <h2 class="h5" id="seguimiento">{{ __('Seguir mi pedido') }}</h2>
    <p>{{ __('Con tu código de seguimiento (empieza con TRK-) entra en :url. No necesitas cuenta. Verás cada paso: recibido, asignado, en camino y entregado.', ['url' => route('tracking.index')]) }}</p>
    <p>{{ __('El código llega en el correo de tu compra y también te lo puede mandar el transportista por WhatsApp. Por tu privacidad, la página no muestra tu dirección ni tu teléfono.') }}</p>

    <h2 class="h5 mt-4" id="entrega">{{ __('El día de la entrega') }}</h2>
    <ul>
        <li>{{ __('Te avisamos cuando el transportista sale con tu paquete. Puede escribirte por WhatsApp para confirmar la dirección.') }}</li>
        <li>{{ __('Si pagas al recibir, ten el monto listo; el transportista lo registra al entregar.') }}</li>
        <li>{{ __('Puede tomar una foto del paquete entregado y pedir una firma: es tu garantía de que llegó.') }}</li>
        <li>{{ trans_choice('Si no te encontramos, lo intentamos otra vez. Después de :count intento, el paquete vuelve a la bodega y te contactamos.|Si no te encontramos, lo intentamos otra vez. Después de :count intentos, el paquete vuelve a la bodega y te contactamos.', (int) $settings->get('delivery.max_attempts'), ['count' => (int) $settings->get('delivery.max_attempts')]) }}</li>
    </ul>

    <h2 class="h5 mt-4" id="reclamos">{{ __('Reclamos y devoluciones') }}</h2>
    <p>{{ __('Si tu paquete llegó dañado, falta algo, llegó un producto equivocado o quieres devolverlo, abre tu seguimiento y toca «¿Algún problema con tu pedido?». Tienes :days días desde la entrega.', ['days' => $windowDays]) }}</p>
    <ul>
        <li>{{ __('Agrega una foto: es obligatoria si llegó dañado o equivocado, y ayuda a aprobarlo más rápido.') }}</li>
        @if ($settings->get('claims.auto_returns'))
            <li>{{ __('Las devoluciones a tiempo se aprueban al instante y te damos un código para seguir la recolección.') }}</li>
        @endif
        <li>{{ __('Te escribimos por correo en cada paso, y siempre puedes ver el estado en la misma página.') }}</li>
    </ul>

    <h2 class="h5 mt-4" id="reembolsos">{{ __('Reembolsos') }}</h2>
    @if ((float) $settings->get('claims.auto_approve_max') > 0)
        <p>{{ __('Los reembolsos pequeños con foto se aprueban al momento, sin esperar a que alguien los revise. El resto lo revisa una persona, normalmente en un día hábil.') }}</p>
    @else
        <p>{{ __('Cada reembolso lo revisa una persona, normalmente en un día hábil.') }}</p>
    @endif
    <p>{{ __('Si pagaste en línea, el dinero vuelve por el mismo medio; si pagaste al recibir, te contactamos para devolvértelo.') }}</p>

    @include('help._articles')

    <div class="card card-body mt-4">
        <h2 class="h6">{{ __('¿Sigues con dudas?') }}</h2>
        <div class="d-flex flex-wrap gap-2">
            @if ($whatsapp)<a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="btn btn-whatsapp btn-sm">{{ __('Escríbenos por WhatsApp') }}</a>@endif
            @if ($settings->get('contact_email'))<a href="mailto:{{ $settings->get('contact_email') }}" class="btn btn-outline-secondary btn-sm">{{ $settings->get('contact_email') }}</a>@endif
        </div>
    </div>
</div>
@endsection
