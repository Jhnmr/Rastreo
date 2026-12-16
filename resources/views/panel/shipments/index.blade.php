@extends('layouts.panel')

@section('title', __('Envíos'))

@section('actions')
    <a href="{{ route('panel.shipments.create') }}" class="btn btn-primary">{{ __('Nuevo envío') }}</a>
@endsection

@section('content')
@if ($unassigned > 0)
    <div class="alert alert-warning py-2">{{ trans_choice(':count envío espera transportista.|:count envíos esperan transportista.', $unassigned, ['count' => $unassigned]) }}</div>
@endif

<ul class="nav nav-pills mb-3 gap-1 flex-wrap">
    <li class="nav-item"><a href="{{ route('panel.shipments.index', array_filter(['q' => $search, 'transportista' => $courier])) }}" @class(['nav-link py-1', 'active' => $status === null])>{{ __('Todos') }}</a></li>
    @foreach (\App\Models\Shipment::STATUSES as $key => $label)
        <li class="nav-item"><a href="{{ route('panel.shipments.index', array_filter(['estado' => $key, 'q' => $search, 'transportista' => $courier])) }}" @class(['nav-link py-1', 'active' => $status === $key])>{{ __($label) }} <span class="badge text-bg-light border">{{ $counts[$key] ?? 0 }}</span></a></li>
    @endforeach
</ul>

<form method="GET" class="row g-2 mb-3">
    @if ($status)<input type="hidden" name="estado" value="{{ $status }}">@endif
    <div class="col-md-6"><input type="search" name="q" value="{{ $search }}" class="form-control" placeholder="{{ __('Código, pedido, nombre o teléfono') }}" aria-label="{{ __('Buscar') }}"></div>
    <div class="col-md-4">
        <select name="transportista" class="form-select" aria-label="{{ __('Transportista') }}">
            <option value="">{{ __('Todos los transportistas') }}</option>
            @foreach ($couriers as $person)
                <option value="{{ $person->id }}" @selected($courier === $person->id)>{{ $person->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2 d-grid"><button type="submit" class="btn btn-outline-primary">{{ __('Buscar') }}</button></div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr>
                <th>{{ __('Código') }}</th><th>{{ __('Cliente') }}</th><th>{{ __('Destino') }}</th><th>{{ __('Transportista') }}</th><th>{{ __('Estado') }}</th>
            </tr></thead>
            <tbody>
                @forelse ($shipments as $shipment)
                    <tr>
                        <td><a href="{{ route('panel.shipments.show', $shipment) }}" class="font-monospace">{{ $shipment->tracking_code }}</a>
                            @if ($shipment->external_reference)<div class="small text-body-secondary">{{ $shipment->store?->name }} {{ $shipment->external_reference }}</div>@endif</td>
                        <td>{{ $shipment->customer_name }}@if ($shipment->collectsOnDelivery())<div class="small text-warning-emphasis">{{ __('Cobrar :amount', ['amount' => $shipment->codLabel()]) }}</div>@endif</td>
                        <td class="small">{{ collect([$shipment->city, $shipment->region])->filter()->join(', ') ?: '—' }}
                            @if ($shipment->delivery_date)<div class="text-body-secondary">{{ $shipment->delivery_date->translatedFormat('D j M') }}</div>@endif</td>
                        <td class="small">{{ $shipment->courier?->name ?? '—' }}</td>
                        <td>@include('partials.status', ['shipment' => $shipment])</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-body-secondary py-4">{{ __('No hay envíos con estos filtros.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $shipments->links('pagination::bootstrap-5') }}</div>
@endsection
