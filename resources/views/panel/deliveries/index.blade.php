@extends('layouts.panel')

@section('title', __('Mi ruta'))

@section('content')
@php($today = $settings->today())
@if ($documentProblems !== [])
    <div class="alert alert-warning py-2 small">
        <div class="fw-semibold">{{ __('Revisa tus documentos con la oficina:') }}</div>
        @foreach ($documentProblems as $problem)
            <div>{{ $problem['label'] }}: @include('panel.couriers._state', ['item' => $problem])</div>
        @endforeach
    </div>
@endif

<ul class="nav nav-pills mb-3 gap-1">
    <li class="nav-item"><a href="{{ route('panel.deliveries.index') }}" @class(['nav-link py-1', 'active' => ! $done])>{{ __('Hoy') }} <span class="badge text-bg-light border">{{ $pendingCount }}</span></a></li>
    <li class="nav-item"><a href="{{ route('panel.deliveries.index', ['ver' => 'terminadas']) }}" @class(['nav-link py-1', 'active' => $done])>{{ __('Terminadas (30 días)') }}</a></li>
</ul>

@if ($done)
    @forelse ($finished as $shipment)
        @include('panel.deliveries._stop', ['shipment' => $shipment])
    @empty
        <div class="card card-body text-center text-body-secondary">{{ __('No tienes entregas terminadas en los últimos 30 días.') }}</div>
    @endforelse
@else
    @if ($route->isNotEmpty())
        @include('panel.deliveries._summary')
        @if ($readyToStart > 0)
            <form method="POST" action="{{ route('panel.deliveries.start') }}" class="d-grid mb-3" data-confirm="{{ trans_choice('Se marcará en camino :count paquete y se avisará al cliente. ¿Salir a ruta?|Se marcarán en camino :count paquetes y se avisará a cada cliente. ¿Salir a ruta?', $readyToStart, ['count' => $readyToStart]) }}">
                @csrf
                <button type="submit" class="btn btn-primary btn-lg">{{ trans_choice('Salir a ruta (:count paquete)|Salir a ruta (:count paquetes)', $readyToStart, ['count' => $readyToStart]) }}</button>
            </form>
        @endif
        <p class="small text-body-secondary mb-2">{{ __('Ordena las paradas con las flechas; el orden se guarda y la oficina lo ve.') }}</p>
        @foreach ($route as $shipment)
            @include('panel.deliveries._stop', ['shipment' => $shipment, 'position' => $loop->iteration, 'first' => $loop->first, 'last' => $loop->last, 'moveRoute' => 'panel.deliveries.move'])
        @endforeach
    @else
        <div class="card card-body text-center text-body-secondary">{{ __('No tienes entregas pendientes para hoy. Cuando te asignen una aparecerá aquí y te llegará un correo.') }}</div>
    @endif

    @if ($upcoming->isNotEmpty())
        <h2 class="h6 mt-4">{{ __('Próximos días') }}</h2>
        @foreach ($upcoming as $shipment)
            @include('panel.deliveries._stop', ['shipment' => $shipment])
        @endforeach
    @endif
@endif
@endsection
