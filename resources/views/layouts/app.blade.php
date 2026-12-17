<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@hasSection('title')@yield('title') · @endif{{ $settings->get('name') }}</title>
    @stack('head')
    @include('partials.pwa-head')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="d-flex flex-column min-vh-100 bg-body-tertiary">
    <header class="border-bottom bg-body">
        <div class="container d-flex align-items-center justify-content-between py-2">
            <a href="{{ route('tracking.index') }}" class="fw-semibold fs-5 text-decoration-none text-body">{{ $settings->get('name') }}</a>
            <a href="{{ route('tracking.index') }}" class="small">{{ __('Rastrear otro pedido') }}</a>
        </div>
    </header>
    <main class="flex-grow-1 py-4">
        <div class="container">
            @yield('content')
        </div>
    </main>
    <footer class="py-3 small text-body-secondary">
        <div class="container d-flex flex-wrap justify-content-between gap-2">
            <span>© {{ now()->year }} {{ $settings->get('name') }} · <a href="{{ route('help.customer') }}" class="link-secondary">{{ __('Ayuda') }}</a></span>
            @if ($settings->get('contact_email'))
                <a href="mailto:{{ $settings->get('contact_email') }}" class="link-secondary">{{ $settings->get('contact_email') }}</a>
            @endif
        </div>
    </footer>
</body>
</html>
