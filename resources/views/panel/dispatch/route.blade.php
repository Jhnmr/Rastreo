@extends('layouts.panel')

@section('title', __('Ruta de :name', ['name' => $courier->name]))

@section('actions')
    @can('admin')<a href="{{ route('panel.couriers.show', $courier) }}" class="btn btn-outline-secondary">{{ __('Ficha') }}</a>@endcan
    <a href="{{ route('panel.dispatch.index', ['transportista' => $courier->id]) }}" class="btn btn-outline-secondary">{{ __('Ver en el mapa') }}</a>
@endsection

@section('content')
@php($today = $settings->today())
<div style="max-width: 760px">
    @if ($route->isNotEmpty())
        @include('panel.deliveries._summary')
        <p class="small text-body-secondary mb-2">{{ __('Cambia el orden con las flechas: el transportista lo ve igual en su celular.') }}</p>
        @foreach ($route as $shipment)
            @include('panel.deliveries._stop', ['shipment' => $shipment, 'position' => $loop->iteration, 'first' => $loop->first, 'last' => $loop->last,
                'moveRoute' => 'panel.dispatch.move', 'link' => route('panel.shipments.show', $shipment)])
        @endforeach
    @else
        <div class="card card-body text-center text-body-secondary">{{ __('No tiene entregas pendientes para hoy.') }}</div>
    @endif

    @if ($upcoming->isNotEmpty())
        <h2 class="h6 mt-4">{{ __('Próximos días') }}</h2>
        @foreach ($upcoming as $shipment)
            @include('panel.deliveries._stop', ['shipment' => $shipment, 'link' => route('panel.shipments.show', $shipment)])
        @endforeach
    @endif
</div>
@endsection
