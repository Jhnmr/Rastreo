@extends('layouts.panel')

@section('title', __('Reportes'))

@section('content')
@php($query = array_filter(['desde' => $from->toDateString(), 'hasta' => $to->toDateString(), 'transportista' => $courier]))
<form method="GET" class="row g-2 mb-3 align-items-end">
    <div class="col-sm-3"><label class="form-label small" for="desde">{{ __('Desde') }}</label><input type="date" id="desde" name="desde" value="{{ $from->toDateString() }}" class="form-control"></div>
    <div class="col-sm-3"><label class="form-label small" for="hasta">{{ __('Hasta') }}</label><input type="date" id="hasta" name="hasta" value="{{ $to->toDateString() }}" class="form-control"></div>
    <div class="col-sm-3"><label class="form-label small" for="transportista">{{ __('Transportista') }}</label>
        <select id="transportista" name="transportista" class="form-select">
            <option value="">{{ __('Todos los transportistas') }}</option>
            @foreach ($couriers as $id => $name)<option value="{{ $id }}" @selected($courier === $id)>{{ $name }}</option>@endforeach
        </select></div>
    <div class="col-sm-3 d-grid"><button type="submit" class="btn btn-outline-primary">{{ __('Ver') }}</button></div>
</form>
<div class="d-flex gap-2 mb-3">
    <a href="{{ route('panel.reports.index', $query + ['formato' => 'pdf']) }}" class="btn btn-sm btn-outline-secondary">{{ __('Descargar PDF') }}</a>
    <a href="{{ route('panel.reports.index', $query + ['formato' => 'excel']) }}" class="btn btn-sm btn-outline-secondary">{{ __('Descargar Excel') }}</a>
</div>
<div class="card"><div class="table-responsive">@include('panel.reports._table')</div></div>
<p class="small text-body-secondary mt-3">{{ __('Los kilómetros salen de los cierres de caja; lo ganado incluye entregas, intentos, extras, kilómetros y ajustes.') }}</p>
@endsection
