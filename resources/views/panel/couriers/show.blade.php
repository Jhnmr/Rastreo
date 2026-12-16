@extends('layouts.panel')

@section('title', __('Ficha de :name', ['name' => $user->name]))

@section('actions')
    <a href="{{ route('panel.dispatch.route', $user) }}" class="btn btn-outline-secondary">{{ __('Ver su ruta') }}</a>
    <a href="{{ route('panel.users.edit', $user) }}" class="btn btn-outline-secondary">{{ __('Cuenta y contraseña') }}</a>
    <a href="{{ route('panel.users.index') }}" class="btn btn-outline-secondary">{{ __('Volver') }}</a>
@endsection

@section('content')
<div class="row g-4">
    <div class="col-lg-6">
        <form method="POST" action="{{ route('panel.couriers.update', $user) }}" class="card card-body" novalidate>
            @csrf
            @method('PUT')
            <h2 class="h6">{{ __('Datos laborales') }}</h2>
            <div class="row g-2">
                <div class="col-md-6"><x-field name="national_id" :label="__('Cédula')" :value="$profile->national_id" maxlength="30" /></div>
                <div class="col-md-6"><x-field name="hired_on" type="date" :label="__('Fecha de ingreso')" :value="$profile->hired_on?->toDateString()" /></div>
                <div class="col-md-6"><x-field name="emergency_contact_name" :label="__('Contacto de emergencia')" :value="$profile->emergency_contact_name" maxlength="120" /></div>
                <div class="col-md-6"><x-field name="emergency_contact_phone" :label="__('Teléfono de emergencia')" :value="$profile->emergency_contact_phone" maxlength="30" /></div>
            </div>
            <h2 class="h6 mt-2">{{ __('Vehículo') }}</h2>
            <div class="row g-2">
                <div class="col-md-6"><x-select name="vehicle_type" :label="__('Tipo')" :options="collect(\App\Models\CourierProfile::VEHICLES)->map(fn ($label) => __($label))" :value="$profile->vehicle_type" /></div>
                <div class="col-md-6"><x-field name="license_category" :label="__('Tipo de licencia')" :value="$profile->license_category" maxlength="20" placeholder="A2" /></div>
                <div class="col-md-6"><x-field name="vehicle_plate" :label="__('Placa')" :value="$profile->vehicle_plate" maxlength="20" class="text-uppercase" /></div>
                <div class="col-md-6"><x-field name="vehicle_description" :label="__('Marca, modelo y color')" :value="$profile->vehicle_description" maxlength="120" /></div>
            </div>
            <h2 class="h6 mt-2">{{ __('Reparto') }}</h2>
            <x-field name="daily_capacity" type="number" min="1" max="500" :label="__('Paquetes por día como máximo')" :value="$profile->daily_capacity" :help="__('La asignación automática no le da más que esto. Vacío: sin límite.')" />
            <div class="mb-3">
                <div class="form-label">{{ __('Zonas que reparte') }}</div>
                @forelse ($zones as $zone)
                    <div class="form-check form-check-inline">
                        <input type="checkbox" class="form-check-input" id="zone-{{ $zone->id }}" name="zones[]" value="{{ $zone->id }}" @checked(in_array($zone->id, old('zones', $user->zones->modelKeys())))>
                        <label class="form-check-label" for="zone-{{ $zone->id }}"><span class="zone-dot" style="background: {{ $zone->color }}"></span> {{ $zone->name }}</label>
                    </div>
                @empty
                    <div class="small text-body-secondary">{{ __('Todavía no hay zonas.') }} <a href="{{ route('panel.zones.create') }}">{{ __('Crear una zona') }}</a></div>
                @endforelse
                <div class="form-text">{{ __('Sin zonas marcadas, puede recibir envíos de cualquier lugar.') }}</div>
            </div>
            <x-field name="notes" type="textarea" rows="2" :label="__('Notas internas')" :value="$profile->notes" maxlength="1000" />
            <div><button type="submit" class="btn btn-primary">{{ __('Guardar') }}</button></div>
        </form>
    </div>

    <div class="col-lg-6">
        <div class="card card-body mb-4">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h2 class="h6 mb-0">{{ __('Documentos al día') }}</h2>
                @include('panel.couriers._status', ['status' => $check['status']])
            </div>
            @if ($check['items'] === [])
                <p class="small text-body-secondary mb-0">{{ __('Su vehículo no exige documentos. Puedes guardar los que quieras abajo.') }}</p>
            @else
                <ul class="list-unstyled small mb-0">
                    @foreach ($check['items'] as $item)
                        <li class="d-flex justify-content-between gap-2 py-1 border-bottom">
                            <span>{{ $item['label'] }}@if ($item['required']) <span class="text-body-secondary">· {{ __('obligatorio') }}</span>@endif</span>
                            @include('panel.couriers._state', ['item' => $item])
                        </li>
                    @endforeach
                </ul>
            @endif
            <p class="form-text mb-0 mt-2">{{ __('Avisamos :days días antes de que venza algo. Con un documento obligatorio vencido o faltante, la asignación automática no le da envíos.', ['days' => $warnDays]) }}</p>
        </div>

        <div class="card card-body mb-4">
            <h2 class="h6">{{ __('Archivo de documentos') }}</h2>
            @forelse ($documents as $document)
                @php($state = $document->state($warnDays))
                <div class="border rounded p-2 mb-2 small d-flex justify-content-between gap-2">
                    <div>
                        <div class="fw-semibold">{{ $document->typeLabel() }}@if ($document->number) · {{ $document->number }}@endif</div>
                        <div>@include('panel.couriers._state', ['item' => ['state' => $state, 'expires_on' => $document->expires_on]])</div>
                        @if ($document->notes)<div class="text-body-secondary">{{ $document->notes }}</div>@endif
                        <div class="text-body-secondary">{{ __('Guardado el :date', ['date' => $document->created_at->setTimezone($settings->timezone())->format('d/m/Y')]) }}@if ($document->uploader) · {{ $document->uploader->name }}@endif</div>
                    </div>
                    <div class="d-flex flex-column gap-1 align-items-end">
                        @if ($document->file_path)
                            <a href="{{ route('panel.couriers.documents.file', [$user, $document]) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary">{{ __('Ver archivo') }}</a>
                        @endif
                        <form method="POST" action="{{ route('panel.couriers.documents.destroy', [$user, $document]) }}" data-confirm="{{ __('¿Borrar este documento y su archivo?') }}">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-link text-danger p-0">{{ __('Borrar') }}</button>
                        </form>
                    </div>
                </div>
            @empty
                <p class="small text-body-secondary">{{ __('Todavía no hay documentos guardados.') }}</p>
            @endforelse

            <details class="mt-2" @if ($errors->hasAny(['type', 'number', 'expires_on', 'file'])) open @endif>
                <summary class="small fw-semibold mb-2">{{ __('Agregar o renovar un documento') }}</summary>
                <form method="POST" action="{{ route('panel.couriers.documents.store', $user) }}" enctype="multipart/form-data" novalidate>
                    @csrf
                    <div class="row g-2">
                        <div class="col-md-6"><x-select name="type" :label="__('Documento')" :options="collect(\App\Models\CourierDocument::TYPES)->map(fn ($label) => __($label))" /></div>
                        <div class="col-md-6"><x-field name="number" :label="__('Número (opcional)')" maxlength="60" /></div>
                        <div class="col-md-6"><x-field name="expires_on" type="date" :label="__('Vence el')" :help="__('Vacío si no vence.')" /></div>
                        <div class="col-md-6"><x-field name="file" type="file" :label="__('Foto o PDF (opcional)')" accept=".pdf,image/*" :help="__('Hasta 10 MB. Solo el administrador lo ve.')" /></div>
                        <div class="col-12"><x-field name="note" :label="__('Nota (opcional)')" maxlength="500" /></div>
                    </div>
                    <p class="form-text">{{ __('Al renovar, agrega el documento nuevo: cuenta el que vence más tarde y el anterior queda de historial.') }}</p>
                    <button type="submit" class="btn btn-outline-primary">{{ __('Guardar documento') }}</button>
                </form>
            </details>
        </div>
    </div>
</div>
@endsection
