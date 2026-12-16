@extends('layouts.panel')

@section('title', __('Equipo'))

@section('actions')
    <a href="{{ route('panel.users.create') }}" class="btn btn-primary">{{ __('Agregar persona') }}</a>
@endsection

@section('content')
<div class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>{{ __('Nombre') }}</th><th>{{ __('Rol') }}</th><th>{{ __('Teléfono') }}</th><th>{{ __('Entregas abiertas') }}</th><th></th></tr></thead>
            <tbody>
                @foreach ($users as $user)
                    <tr @class(['text-body-secondary' => ! $user->active])>
                        <td>{{ $user->name }}<div class="small text-body-secondary">{{ $user->email }}</div></td>
                        <td>{{ $user->roleLabel() }} @unless ($user->active)<span class="badge text-bg-secondary">{{ __('Inactivo') }}</span>@endunless
                            @if ($user->isCourier())
                                <div>@include('panel.couriers._status', ['status' => $documentStatus[$user->id]])</div>
                                @if ($user->zones->isNotEmpty())<div class="small text-body-secondary">{{ $user->zones->pluck('name')->join(', ') }}</div>@endif
                            @endif</td>
                        <td class="small">{{ $user->phone ?: '—' }}</td>
                        <td>{{ $user->isCourier() ? $user->open_count : '—' }}</td>
                        <td class="text-end text-nowrap">
                            @if ($user->isCourier())<a href="{{ route('panel.couriers.show', $user) }}" class="btn btn-sm btn-outline-primary">{{ __('Ficha') }}</a>@endif
                            <a href="{{ route('panel.users.edit', $user) }}" class="btn btn-sm btn-outline-secondary">{{ __('Editar') }}</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
<p class="small text-body-secondary mt-3">{{ __('Administrador: todo. Despachador: envíos, asignaciones, mapa y rutas. Transportista: solo su ruta, desde el celular.') }}</p>
@endsection
