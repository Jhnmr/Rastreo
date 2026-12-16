@extends('layouts.panel')

@section('title', __('Envíos'))

@section('actions')
    <a href="{{ route('panel.shipments.create') }}" class="btn btn-primary">{{ __('Nuevo envío') }}</a>
@endsection

@section('content')
@if ($unassigned > 0)
    <div class="alert alert-warning py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span>{{ trans_choice(':count envío espera transportista.|:count envíos esperan transportista.', $unassigned, ['count' => $unassigned]) }}</span>
        <form method="POST" action="{{ route('panel.shipments.auto-assign') }}" data-confirm="{{ __('Se reparten entre los transportistas de cada zona, con documentos al día, al que tenga menos paquetes. ¿Continuar?') }}">
            @csrf
            <button type="submit" class="btn btn-sm btn-warning">{{ __('Asignar automáticamente') }}</button>
        </form>
    </div>
@endif

<ul class="nav nav-pills mb-3 gap-1 flex-wrap">
    <li class="nav-item"><a href="{{ route('panel.shipments.index', array_filter(['q' => $search, 'transportista' => $courier, 'zona' => $zone])) }}" @class(['nav-link py-1', 'active' => $status === null])>{{ __('Todos') }}</a></li>
    @foreach (\App\Models\Shipment::STATUSES as $key => $label)
        <li class="nav-item"><a href="{{ route('panel.shipments.index', array_filter(['estado' => $key, 'q' => $search, 'transportista' => $courier, 'zona' => $zone])) }}" @class(['nav-link py-1', 'active' => $status === $key])>{{ __($label) }} <span class="badge text-bg-light border">{{ $counts[$key] ?? 0 }}</span></a></li>
    @endforeach
</ul>

<form method="GET" class="row g-2 mb-3">
    @if ($status)<input type="hidden" name="estado" value="{{ $status }}">@endif
    <div class="col-md-4"><input type="search" name="q" value="{{ $search }}" class="form-control" placeholder="{{ __('Código, pedido, nombre o teléfono') }}" aria-label="{{ __('Buscar') }}"></div>
    <div class="col-md-3">
        <select name="zona" class="form-select" aria-label="{{ __('Zona') }}">
            <option value="">{{ __('Todas las zonas') }}</option>
            @foreach ($zones as $item)
                <option value="{{ $item->id }}" @selected($zone === $item->id)>{{ $item->name }}</option>
            @endforeach
            <option value="sin" @selected($zone === 'sin')>{{ __('Sin zona') }}</option>
        </select>
    </div>
    <div class="col-md-3">
        <select name="transportista" class="form-select" aria-label="{{ __('Transportista') }}">
            <option value="">{{ __('Todos los transportistas') }}</option>
            @foreach ($couriers as $person)
                <option value="{{ $person->id }}" @selected($courier === $person->id)>{{ $person->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2 d-grid"><button type="submit" class="btn btn-outline-primary">{{ __('Buscar') }}</button></div>
</form>

<form method="POST" action="{{ route('panel.shipments.bulk-assign') }}" id="bulk-form" class="d-flex flex-wrap align-items-center gap-2 mb-2" data-bulk>
    @csrf
    <span class="small text-body-secondary" data-bulk-count data-template="{{ __('Marcados: :count') }}">{{ __('Marcados: :count', ['count' => 0]) }}</span>
    <select name="courier" class="form-select form-select-sm w-auto" aria-label="{{ __('Asignar a') }}" required>
        <option value="auto">{{ __('Asignar automáticamente') }}</option>
        @foreach ($courierOptions as $id => $label)
            <option value="{{ $id }}">{{ __('Asignar a :name', ['name' => $label]) }}</option>
        @endforeach
    </select>
    <button type="submit" class="btn btn-sm btn-outline-primary" data-bulk-submit disabled>{{ __('Asignar marcados') }}</button>
    @error('shipments')<span class="small text-danger">{{ $message }}</span>@enderror
</form>
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr>
                <th style="width: 1%"><input type="checkbox" class="form-check-input" data-bulk-all aria-label="{{ __('Marcar todos') }}"></th>
                <th>{{ __('Código') }}</th><th>{{ __('Cliente') }}</th><th>{{ __('Destino') }}</th><th>{{ __('Transportista') }}</th><th>{{ __('Estado') }}</th>
            </tr></thead>
            <tbody>
                @forelse ($shipments as $shipment)
                    <tr>
                        <td>@if (in_array($shipment->status, \App\Models\Shipment::ACTIVE, true))<input type="checkbox" class="form-check-input" name="shipments[]" value="{{ $shipment->id }}" form="bulk-form" data-bulk-item aria-label="{{ __('Marcar :code', ['code' => $shipment->tracking_code]) }}">@endif</td>
                        <td><a href="{{ route('panel.shipments.show', $shipment) }}" class="font-monospace">{{ $shipment->tracking_code }}</a>
                            @if ($shipment->external_reference)<div class="small text-body-secondary">{{ $shipment->store?->name }} {{ $shipment->external_reference }}</div>@endif</td>
                        <td>{{ $shipment->customer_name }}@if ($shipment->collectsOnDelivery())<div class="small text-warning-emphasis">{{ __('Cobrar :amount', ['amount' => $shipment->codLabel()]) }}</div>@endif</td>
                        <td class="small">{{ collect([$shipment->city, $shipment->region])->filter()->join(', ') ?: '—' }}
                            @if ($shipment->zone)<div><span class="zone-dot" style="background: {{ $shipment->zone->color }}"></span> {{ $shipment->zone->name }}</div>@endif
                            @if ($shipment->delivery_date)<div class="text-body-secondary">{{ $shipment->delivery_date->translatedFormat('D j M') }}</div>@endif</td>
                        <td class="small">{{ $shipment->courier?->name ?? '—' }}</td>
                        <td>@include('partials.status', ['shipment' => $shipment])</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-body-secondary py-4">{{ __('No hay envíos con estos filtros.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $shipments->links('pagination::bootstrap-5') }}</div>
@endsection
