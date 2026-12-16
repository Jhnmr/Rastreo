@extends('layouts.panel')

@section('title', __('Reclamos y devoluciones'))

@section('content')
<ul class="nav nav-pills mb-3 gap-1">
    @foreach (\App\Models\Claim::STATUSES as $key => $label)
        <li class="nav-item"><a href="{{ route('panel.claims.index', ['estado' => $key]) }}" @class(['nav-link py-1', 'active' => $status === $key])>{{ __($label) }} <span class="badge text-bg-light border">{{ $counts[$key] ?? 0 }}</span></a></li>
    @endforeach
</ul>
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>{{ __('Reclamo') }}</th><th>{{ __('Cliente') }}</th><th>{{ __('Problema') }}</th><th>{{ __('Pide') }}</th><th>{{ __('Fecha') }}</th></tr></thead>
            <tbody>
                @forelse ($claims as $claim)
                    <tr>
                        <td><a href="{{ route('panel.claims.show', $claim) }}" class="font-monospace">{{ $claim->code }}</a>
                            @if ($claim->automatic)<div><span class="badge text-bg-light border">{{ __('Automático') }}</span></div>@endif</td>
                        <td>{{ $claim->shipment->customer_name }}<div class="small text-body-secondary font-monospace">{{ $claim->shipment->tracking_code }}</div></td>
                        <td class="small">{{ $claim->typeLabel() }}</td>
                        <td class="small">{{ $claim->requestedLabel() }}@if ($claim->amount) · {{ $claim->currency }} {{ number_format($claim->amount, 2) }}@endif</td>
                        <td class="small text-nowrap">{{ $claim->created_at->setTimezone($settings->timezone())->format('d/m/Y H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-body-secondary py-4">{{ __('No hay reclamos en esta lista.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $claims->links('pagination::bootstrap-5') }}</div>
<p class="small text-body-secondary mt-3">{{ __('Las reglas automáticas se ajustan en Ajustes. Los reembolsos de pedidos ya pagados se le avisan a la tienda para que devuelva el dinero.') }}</p>
@endsection
