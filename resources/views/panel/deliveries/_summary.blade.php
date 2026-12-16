{{-- Resumen de la ruta. Variables: $route, $toCollect, $mapsUrl --}}
<div class="card card-body mb-3">
    <div class="d-flex flex-wrap gap-4">
        <div><div class="small text-body-secondary">{{ __('Paradas') }}</div><div class="fs-4 fw-semibold">{{ $route->count() }}</div></div>
        @isset($deliveredToday)
            <div><div class="small text-body-secondary">{{ __('Entregadas hoy') }}</div><div class="fs-4 fw-semibold text-success">{{ $deliveredToday }}</div></div>
        @endisset
        @if ($toCollect !== [])
            <div><div class="small text-body-secondary">{{ __('Por cobrar') }}</div>
                @foreach ($toCollect as $currency => $amount)
                    <div class="fs-5 fw-semibold text-warning-emphasis">{{ trim($currency.' '.number_format($amount, 2)) }}</div>
                @endforeach
            </div>
        @endif
    </div>
    @if ($mapsUrl)
        <div class="mt-3">
            <a href="{{ $mapsUrl }}" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm">{{ __('Abrir la ruta en Google Maps') }}</a>
            @if ($route->count() > \App\Services\RouteService::MAPS_STOPS)
                <div class="form-text">{{ __('Google Maps abre las primeras :count paradas; al terminarlas, vuelve a abrirla.', ['count' => \App\Services\RouteService::MAPS_STOPS]) }}</div>
            @endif
        </div>
    @endif
</div>
