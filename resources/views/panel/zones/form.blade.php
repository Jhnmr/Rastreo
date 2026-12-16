@extends('layouts.panel')

@section('title', $zone->exists ? $zone->name : __('Nueva zona'))

@section('actions')
    <a href="{{ route('panel.zones.index') }}" class="btn btn-outline-secondary">{{ __('Volver') }}</a>
@endsection

@section('content')
@php($selected = array_map('intval', old('couriers', $zone->exists ? $zone->couriers->modelKeys() : [])))
<form method="POST" action="{{ $zone->exists ? route('panel.zones.update', $zone) : route('panel.zones.store') }}" class="card card-body" style="max-width: 720px" novalidate>
    @csrf
    @if ($zone->exists) @method('PUT') @endif
    <div class="row g-2">
        <div class="col-md-9"><x-field name="name" :label="__('Nombre')" :value="$zone->name" maxlength="80" required placeholder="{{ __('Gran Área Metropolitana') }}" /></div>
        <div class="col-md-3"><x-field name="color" type="color" :label="__('Color en el mapa')" :value="$zone->color" class="form-control-color w-100" /></div>
    </div>
    <x-field name="places_text" type="textarea" rows="5" :label="__('Ciudades, cantones o provincias que cubre')" :value="implode(PHP_EOL, $zone->places ?? [])" required
        :help="__('Uno por línea, como los escribe la tienda en la dirección. No importan mayúsculas ni tildes.')" />
    <div class="mb-3">
        <div class="form-label">{{ __('Transportistas de la zona') }}</div>
        @forelse ($couriers as $courier)
            <div class="form-check form-check-inline">
                <input type="checkbox" class="form-check-input" id="courier-{{ $courier->id }}" name="couriers[]" value="{{ $courier->id }}" @checked(in_array($courier->id, $selected, true))>
                <label class="form-check-label @unless ($courier->active) text-body-secondary @endunless" for="courier-{{ $courier->id }}">{{ $courier->name }}</label>
            </div>
        @empty
            <div class="small text-body-secondary">{{ __('Todavía no hay transportistas en el equipo.') }}</div>
        @endforelse
    </div>
    <x-field name="delivery_bonus" type="number" step="0.01" min="0" :label="__('Extra por entrega en esta zona (:currency)', ['currency' => $settings->get('pay.currency')])" :value="$zone->delivery_bonus ?? 0"
        :help="__('Se le suma al transportista por cada paquete entregado aquí, por ejemplo si queda lejos o es de difícil acceso.')" />
    <x-field name="notes" :label="__('Notas (opcional)')" :value="$zone->notes" maxlength="500" />
    <input type="hidden" name="active" value="0">
    <x-check name="active" :label="__('Activa (los envíos nuevos pueden caer en ella)')" :checked="$zone->exists ? $zone->active : true" />
    <div><button type="submit" class="btn btn-primary">{{ __('Guardar') }}</button></div>
</form>
@if ($zone->exists)
    <form method="POST" action="{{ route('panel.zones.destroy', $zone) }}" class="mt-3" data-confirm="{{ __('¿Borrar la zona? Sus envíos quedan sin zona.') }}">
        @csrf @method('DELETE')
        <button type="submit" class="btn btn-outline-danger">{{ __('Borrar zona') }}</button>
    </form>
@endif
@endsection
