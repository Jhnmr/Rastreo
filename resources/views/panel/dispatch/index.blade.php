@extends('layouts.panel')

@section('title', __('Mapa y rutas'))

@push('head')
    @vite('resources/js/map.js')
@endpush

@section('actions')
    <form method="GET" class="d-flex gap-2">
        @if ($selected)<input type="hidden" name="transportista" value="{{ $selected }}">@endif
        <input type="date" name="fecha" value="{{ $day->toDateString() }}" max="{{ now($settings->timezone())->toDateString() }}" class="form-control form-control-sm" aria-label="{{ __('Fecha') }}" onchange="this.form.submit()">
        <a href="{{ route('panel.dispatch.index', array_filter(['transportista' => $selected])) }}" class="btn btn-sm btn-outline-secondary text-nowrap">{{ __('Actualizar') }}</a>
    </form>
@endsection

@section('content')
<div class="row g-3">
    <div class="col-lg-8">
        <div class="card overflow-hidden">
            <div id="dispatch-map" class="dispatch-map" data-map='@json($mapData)' role="region" aria-label="{{ __('Mapa de transportistas') }}"></div>
        </div>
        <div class="small text-body-secondary mt-2 d-flex flex-wrap gap-3">
            <span><span class="legend-dot bg-primary"></span> {{ __('Transportista (última ubicación)') }}</span>
            <span><span class="legend-dot bg-success"></span> {{ __('Entregado') }}</span>
            <span><span class="legend-dot bg-danger"></span> {{ __('Intento fallido') }}</span>
            @if ($selected)<span><span class="legend-line"></span> {{ __('Recorrido del día') }}</span>@endif
        </div>
        <p class="small text-body-secondary mt-1 mb-0">{{ __('La ubicación llega cada pocos minutos mientras el transportista tiene paquetes en camino y la pantalla de su ruta abierta. No es en tiempo real.') }}</p>
    </div>
    <div class="col-lg-4">
        <div class="list-group">
            <a href="{{ route('panel.dispatch.index', ['fecha' => $isToday ? null : $day->toDateString()]) }}" @class(['list-group-item list-group-item-action small', 'active' => ! $selected])>{{ __('Todos los transportistas') }}</a>
            @forelse ($board as $row)
                @php($fresh = $row['located_at'] && $row['located_at']->gt(now()->subMinutes(10)))
                <div @class(['list-group-item', 'list-group-item-primary' => $selected === $row['user']->id])>
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <a href="{{ route('panel.dispatch.index', array_filter(['transportista' => $row['user']->id, 'fecha' => $isToday ? null : $day->toDateString()])) }}" class="fw-semibold text-decoration-none">{{ $row['user']->name }}</a>
                        @unless ($row['documents'] === 'ok')@include('panel.couriers._status', ['status' => $row['documents']])@endunless
                    </div>
                    <div class="small d-flex flex-wrap gap-2 mt-1">
                        @if ($isToday)<span>{{ __('Pendientes: :count', ['count' => $row['pending']]) }}</span>@endif
                        @if ($isToday && $row['moving'])<span class="text-info-emphasis">{{ __('En camino: :count', ['count' => $row['moving']]) }}</span>@endif
                        <span class="text-success">{{ __('Entregados: :count', ['count' => $row['delivered']]) }}</span>
                        @if ($row['failed'])<span class="text-danger">{{ __('Fallidos: :count', ['count' => $row['failed']]) }}</span>@endif
                    </div>
                    <div class="small text-body-secondary">
                        @if ($row['located_at'])
                            <span @class(['text-success' => $fresh])>●</span> {{ __('Ubicación :ago', ['ago' => $row['located_at']->diffForHumans()]) }}
                        @else
                            {{ __('Sin ubicación todavía') }}
                        @endif
                        · <a href="{{ route('panel.dispatch.route', $row['user']) }}">{{ __('Ver ruta') }}</a>
                    </div>
                </div>
            @empty
                <div class="list-group-item small text-body-secondary">{{ __('No hay transportistas activos.') }}</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
