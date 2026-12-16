@extends('layouts.panel')

@section('title', __('Cierre de caja'))

@section('actions')
    <form method="GET" class="d-flex gap-2">
        <input type="date" name="fecha" value="{{ $day->toDateString() }}" max="{{ $settings->today()->toDateString() }}" class="form-control form-control-sm" aria-label="{{ __('Fecha') }}" onchange="this.form.submit()">
    </form>
@endsection

@section('content')
@php($money = fn ($amounts) => \App\Services\ReportService::money($amounts))
<p class="small text-body-secondary">{{ __('Al final del día, cuenta con cada transportista lo que cobró contra entrega. Al cerrar, se le suman al pago los kilómetros que recorrió.') }}</p>
@forelse ($rows as $row)
    <div class="card card-body mb-3">
        <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
            <h2 class="h6 mb-0">{{ $row['user']->name }}</h2>
            @if ($row['closing'])
                <span @class(['badge', 'text-bg-success' => $row['closing']->isBalanced(), 'text-bg-danger' => ! $row['closing']->isBalanced()])>
                    {{ $row['closing']->isBalanced() ? __('Cerrada sin diferencias') : __('Cerrada con diferencia') }}</span>
            @endif
        </div>
        @if ($row['closing'])
            @php($closing = $row['closing'])
            <div class="row small g-2">
                <div class="col-sm-3"><div class="text-body-secondary">{{ __('Entregas') }}</div>{{ $closing->deliveries }}</div>
                <div class="col-sm-3"><div class="text-body-secondary">{{ __('Cobró') }}</div>{{ $money($closing->expected) }}</div>
                <div class="col-sm-3"><div class="text-body-secondary">{{ __('Entregó en la oficina') }}</div>{{ $money($closing->received) }}</div>
                <div class="col-sm-3"><div class="text-body-secondary">{{ __('Kilómetros') }}</div>{{ number_format($closing->kilometers, 1) }}</div>
            </div>
            @unless ($closing->isBalanced())
                <div class="small text-danger mt-2">{{ __('Diferencia: :amount', ['amount' => $money($closing->differences())]) }}</div>
            @endunless
            <div class="small text-body-secondary mt-1">{{ __('Cerró :name a las :time', ['name' => $closing->closer?->name ?? '—', 'time' => $closing->created_at->setTimezone($settings->timezone())->format('H:i')]) }}@if ($closing->notes) · {{ $closing->notes }}@endif</div>
            @can('admin')
                <form method="POST" action="{{ route('panel.closings.destroy', $closing) }}" class="mt-2" data-confirm="{{ __('¿Borrar este cierre para hacerlo de nuevo?') }}">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-link text-danger p-0">{{ __('Borrar cierre') }}</button>
                </form>
            @endcan
        @else
            @php($expected = $row['totals']['expected'])
            <form method="POST" action="{{ route('panel.closings.store', $row['user']) }}" class="row g-2 align-items-end" novalidate>
                @csrf
                <input type="hidden" name="day" value="{{ $day->toDateString() }}">
                <div class="col-sm-3 small"><div class="text-body-secondary">{{ __('Entregas') }}</div>{{ $row['totals']['deliveries'] }}</div>
                <div class="col-sm-3 small"><div class="text-body-secondary">{{ __('Debe entregar') }}</div><span class="fw-semibold">{{ $money($expected) }}</span></div>
                @foreach ($expected ?: [$currency => 0] as $code => $amount)
                    <div class="col-sm-3">
                        <label class="form-label small mb-1" for="r-{{ $row['user']->id }}-{{ $code }}">{{ __('Recibido (:currency)', ['currency' => $code]) }}</label>
                        <input type="number" step="0.01" min="0" class="form-control form-control-sm" id="r-{{ $row['user']->id }}-{{ $code }}" name="received[{{ $code }}]" value="{{ $amount }}">
                    </div>
                @endforeach
                <div class="col-sm-9"><input type="text" name="notes" maxlength="500" class="form-control form-control-sm" placeholder="{{ __('Nota (opcional)') }}" aria-label="{{ __('Nota') }}"></div>
                <div class="col-sm-3 d-grid"><button type="submit" class="btn btn-sm btn-primary">{{ __('Cerrar caja') }}</button></div>
            </form>
        @endif
    </div>
@empty
    <div class="card card-body text-center text-body-secondary">{{ __('No hay transportistas con entregas ese día.') }}</div>
@endforelse
@error('day')<div class="alert alert-danger">{{ $message }}</div>@enderror
@endsection
