@extends('layouts.panel')

@section('title', __('Ayuda para el equipo'))

@section('content')
@php($me = auth()->user())
<div class="help-body" style="max-width: 820px">
    <nav class="d-flex flex-wrap gap-2 mb-4 small">
        <a href="#transportista" class="btn btn-sm btn-outline-secondary">{{ __('Guía del transportista') }}</a>
        @if ($me->managesShipments())<a href="#despacho" class="btn btn-sm btn-outline-secondary">{{ __('Guía de despacho') }}</a>@endif
        @if ($me->isAdmin())<a href="#administracion" class="btn btn-sm btn-outline-secondary">{{ __('Guía de administración') }}</a>@endif
        <a href="{{ route('help.customer') }}" class="btn btn-sm btn-outline-secondary">{{ __('Lo que ve el cliente') }}</a>
    </nav>

    <h2 class="h5" id="transportista">{{ __('Guía del transportista') }}</h2>
    <ol>
        <li>{{ __('Abre «Mi ruta» en el celular. Ordena las paradas con las flechas y toca «Salir a ruta»: cada cliente recibe el aviso de que vas en camino.') }}</li>
        <li>{{ __('Con «Abrir la ruta en Google Maps» o el botón Waze de cada parada llegas sin escribir direcciones. Los botones de WhatsApp ya traen el mensaje escrito.') }}</li>
        <li>{{ __('Mientras tengas paquetes en camino y la pantalla abierta, la oficina ve por dónde vas. Puedes pausarlo; los kilómetros solo se cuentan con la ubicación encendida.') }}</li>
        <li>{{ __('Al entregar: toma la foto, pide la firma si la pantalla la pide, escribe quién recibe y marca «Cobré» si había que cobrar.') }}</li>
        <li>{{ __('Si no se puede entregar, registra el intento fallido con el motivo y, si quedaron, la fecha para volver.') }}</li>
        <li>{{ __('Al final del día entrega en la oficina el efectivo cobrado para el cierre de caja.') }}</li>
        <li>{{ __('Sube tus gastos en «Mis gastos» con la foto de la factura; aprobados, se suman a tu próximo pago. En «Mis pagos» ves lo que llevas ganado y tu calificación.') }}</li>
    </ol>

    @if ($me->managesShipments())
        <h2 class="h5 mt-4" id="despacho">{{ __('Guía de despacho') }}</h2>
        <ul>
            <li>{{ __('Los pedidos de la tienda llegan solos a «Envíos»; los de teléfono o WhatsApp se crean con «Nuevo envío». Cada uno cae en su zona por la ciudad.') }}</li>
            <li>{{ __('Asigna uno por uno, marca varios y asígnalos juntos, o usa «Asignar automáticamente» para repartirlos parejo entre quienes tienen documentos al día.') }}</li>
            <li>{{ __('En «Mapa y rutas» ves cómo va cada transportista, su última ubicación y su recorrido; desde ahí puedes ordenar su ruta.') }}</li>
            <li>{{ __('En «Cierre de caja», al final del día, anota lo que entregó cada uno. Si no cuadra, la diferencia queda registrada.') }}</li>
            <li>{{ __('Un paquete devuelto a la bodega se vuelve a asignar desde su envío, o se cancela con el motivo.') }}</li>
        </ul>
    @endif

    @if ($me->isAdmin())
        <h2 class="h5 mt-4" id="administracion">{{ __('Guía de administración') }}</h2>
        <ul>
            <li>{{ __('Equipo: agrega a cada persona con su rol; la contraseña se muestra una sola vez. En la ficha del transportista guarda su vehículo, sus zonas y sus documentos con vencimiento.') }}</li>
            <li>{{ __('Pagos: cada entrega suma con la tarifa del día. Revisa el estado de cuenta, agrega ajustes y registra el pago cuando lo hagas.') }}</li>
            <li>{{ __('Gastos: aprueba o rechaza con una nota; lo aprobado se reembolsa en el próximo pago.') }}</li>
            <li>{{ __('Reclamos: las reglas automáticas aprueban las devoluciones a tiempo y los reembolsos pequeños con foto. El resto lo decides tú; si fue culpa del transportista, puedes descontárselo.') }}</li>
            <li>{{ __('Reportes: elige el periodo y descárgalo en PDF o Excel.') }}</li>
            <li>{{ __('Ajustes: tarifas, reglas de asignación, plazos de reclamos y lo que se pide como prueba de entrega.') }}</li>
        </ul>
    @endif

    @include('help._articles')
</div>
@endsection
