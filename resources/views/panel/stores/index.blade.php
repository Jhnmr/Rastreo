@extends('layouts.panel')

@section('title', __('Tiendas conectadas'))

@section('actions')
    <a href="{{ route('panel.stores.create') }}" class="btn btn-primary">{{ __('Conectar tienda') }}</a>
@endsection

@section('content')
<p class="text-body-secondary small">{{ __('Cada tienda manda sus pedidos con su propio token y recibe los cambios de estado en su webhook.') }}</p>
<div class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>{{ __('Tienda') }}</th><th>{{ __('Token') }}</th><th>{{ __('Envíos') }}</th><th>{{ __('Último uso') }}</th><th></th></tr></thead>
            <tbody>
                @forelse ($stores as $store)
                    <tr @class(['text-body-secondary' => ! $store->active])>
                        <td>{{ $store->name }} @unless ($store->active)<span class="badge text-bg-secondary">{{ __('Inactiva') }}</span>@endunless
                            <div class="small text-body-secondary">{{ $store->webhook_url ?: __('Sin webhook') }}</div></td>
                        <td><code>{{ $store->token_hint }}…</code></td>
                        <td>{{ $store->shipments_count }}</td>
                        <td class="small">{{ $store->last_used_at?->setTimezone($settings->timezone())->format('d/m/Y H:i') ?? '—' }}</td>
                        <td class="text-end"><a href="{{ route('panel.stores.edit', $store) }}" class="btn btn-sm btn-outline-secondary">{{ __('Editar') }}</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-body-secondary py-4">{{ __('Todavía no hay tiendas conectadas.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
