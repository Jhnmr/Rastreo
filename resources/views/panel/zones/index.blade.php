@extends('layouts.panel')

@section('title', __('Zonas de reparto'))

@section('actions')
    <a href="{{ route('panel.zones.create') }}" class="btn btn-primary">{{ __('Nueva zona') }}</a>
@endsection

@section('content')
@if ($withoutZone > 0)
    <div class="alert alert-light border py-2 small">{{ trans_choice(':count envío pendiente no cae en ninguna zona: revisa su ciudad o agrega el lugar a una zona.|:count envíos pendientes no caen en ninguna zona: revisa su ciudad o agrega el lugar a una zona.', $withoutZone, ['count' => $withoutZone]) }}</div>
@endif
<div class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>{{ __('Zona') }}</th><th>{{ __('Lugares') }}</th><th>{{ __('Transportistas') }}</th><th>{{ __('Envíos pendientes') }}</th><th></th></tr></thead>
            <tbody>
                @forelse ($zones as $zone)
                    <tr @class(['text-body-secondary' => ! $zone->active])>
                        <td class="text-nowrap"><span class="zone-dot" style="background: {{ $zone->color }}"></span> {{ $zone->name }}
                            @unless ($zone->active)<span class="badge text-bg-secondary">{{ __('Inactiva') }}</span>@endunless</td>
                        <td class="small">{{ \Illuminate\Support\Str::limit(implode(', ', $zone->places ?? []), 120) }}</td>
                        <td class="small">{{ $zone->couriers->pluck('name')->join(', ') ?: __('Nadie en particular') }}</td>
                        <td>{{ $zone->open_count }}</td>
                        <td class="text-end"><a href="{{ route('panel.zones.edit', $zone) }}" class="btn btn-sm btn-outline-secondary">{{ __('Editar') }}</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-body-secondary py-4">{{ __('Sin zonas todavía. Crea una por cada área que reparte un mismo grupo de transportistas.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<p class="small text-body-secondary mt-3">{{ __('Cada envío cae en la zona que incluye su ciudad o, si no, su provincia. Los transportistas sin zonas cubren cualquier lugar.') }}</p>
@endsection
