<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@hasSection('title')@yield('title') · @endif{{ $settings->get('name') }}</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('partials.pwa-head')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="bg-body-tertiary">
@php($me = auth()->user())
<nav class="navbar navbar-expand-lg bg-body border-bottom">
    <div class="container-fluid">
        <a class="navbar-brand fw-semibold" href="{{ route('panel.home') }}">{{ $settings->get('name') }}</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu" aria-controls="menu" aria-expanded="false" aria-label="{{ __('Menú') }}">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menu">
            <ul class="navbar-nav me-auto">
                @can('deliver')
                    <li class="nav-item"><a @class(['nav-link', 'active' => request()->routeIs('panel.deliveries.*')]) href="{{ route('panel.deliveries.index') }}">{{ __('Mi ruta') }}</a></li>
                    <li class="nav-item"><a @class(['nav-link', 'active' => request()->routeIs('panel.expenses.mine')]) href="{{ route('panel.expenses.mine') }}">{{ __('Mis gastos') }}</a></li>
                    <li class="nav-item"><a @class(['nav-link', 'active' => request()->routeIs('panel.pay.mine')]) href="{{ route('panel.pay.mine') }}">{{ __('Mis pagos') }}</a></li>
                @endcan
                @can('manage-shipments')
                    <li class="nav-item"><a @class(['nav-link', 'active' => request()->routeIs('panel.shipments.*')]) href="{{ route('panel.shipments.index') }}">{{ __('Envíos') }}</a></li>
                    <li class="nav-item"><a @class(['nav-link', 'active' => request()->routeIs('panel.dispatch.*')]) href="{{ route('panel.dispatch.index') }}">{{ __('Mapa y rutas') }}</a></li>
                    <li class="nav-item"><a @class(['nav-link', 'active' => request()->routeIs('panel.closings.*')]) href="{{ route('panel.closings.index') }}">{{ __('Cierre de caja') }}</a></li>
                @endcan
                @can('admin')
                    @php($adminActive = request()->routeIs('panel.users.*', 'panel.couriers.*', 'panel.zones.*', 'panel.pay.index', 'panel.pay.show', 'panel.expenses.index', 'panel.reports.*', 'panel.claims.*', 'panel.help.index', 'panel.help.create', 'panel.help.edit', 'panel.stores.*', 'panel.settings.*', 'panel.activity.*'))
                    <li class="nav-item dropdown">
                        <a @class(['nav-link dropdown-toggle', 'active' => $adminActive]) href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">{{ __('Administración') }}</a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="{{ route('panel.users.index') }}">{{ __('Equipo') }}</a></li>
                            <li><a class="dropdown-item" href="{{ route('panel.zones.index') }}">{{ __('Zonas') }}</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="{{ route('panel.pay.index') }}">{{ __('Pagos a transportistas') }}</a></li>
                            <li><a class="dropdown-item" href="{{ route('panel.expenses.index') }}">{{ __('Gastos por revisar') }}</a></li>
                            <li><a class="dropdown-item" href="{{ route('panel.reports.index') }}">{{ __('Reportes') }}</a></li>
                            <li><a class="dropdown-item" href="{{ route('panel.claims.index') }}">{{ __('Reclamos y devoluciones') }}</a></li>
                            <li><a class="dropdown-item" href="{{ route('panel.help.index') }}">{{ __('Preguntas frecuentes') }}</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="{{ route('panel.stores.index') }}">{{ __('Tiendas conectadas') }}</a></li>
                            <li><a class="dropdown-item" href="{{ route('panel.settings.edit') }}">{{ __('Ajustes') }}</a></li>
                            <li><a class="dropdown-item" href="{{ route('panel.activity.index') }}">{{ __('Actividad') }}</a></li>
                        </ul>
                    </li>
                @endcan
            </ul>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('panel.help.staff') }}" class="small">{{ __('Ayuda') }}</a>
                <span class="small text-body-secondary">{{ $me->name }} · {{ $me->roleLabel() }}</span>
                <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="btn btn-sm btn-outline-secondary">{{ __('Salir') }}</button></form>
            </div>
        </div>
    </div>
</nav>
<main class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h4 mb-0">@yield('title')</h1>
        <div class="d-flex gap-2">@yield('actions')</div>
    </div>
    @include('partials.flash')
    @yield('content')
</main>
@if ($shareLocation ?? false)
    {{-- Mientras tiene paquetes en la calle, el celular avisa dónde está cada pocos segundos. --}}
    <div class="location-chip small" data-location-ping data-url="{{ route('panel.location') }}" data-interval="{{ $locationInterval }}"
        data-on="{{ __('Compartiendo ubicación con la oficina') }}" data-off="{{ __('Ubicación en pausa') }}" data-denied="{{ __('Activa la ubicación del celular para que la oficina vea por dónde vas.') }}">
        <span data-location-text>{{ __('Compartiendo ubicación con la oficina') }}</span>
        <button type="button" class="btn btn-link btn-sm p-0 ms-1" data-location-toggle data-pause="{{ __('Pausar') }}" data-resume="{{ __('Reanudar') }}">{{ __('Pausar') }}</button>
    </div>
@endif
</body>
</html>
