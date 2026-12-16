{{-- Tabla del reporte. Variable: $rows --}}
@php($money = fn ($amounts) => \App\Services\ReportService::money($amounts))
<table class="table table-sm align-middle mb-0 report-table">
    <thead><tr>
        <th>{{ __('Transportista') }}</th><th class="text-end">{{ __('Entregados') }}</th><th class="text-end">{{ __('Fallidos') }}</th>
        <th class="text-end">{{ __('Éxito %') }}</th><th class="text-end">{{ __('Kilómetros') }}</th><th class="text-end">{{ __('Total ganado') }}</th>
        <th class="text-end">{{ __('Gastos reembolsados') }}</th><th class="text-end">{{ __('Cobrado contra entrega') }}</th><th class="text-end">{{ __('Calificación') }}</th>
    </tr></thead>
    <tbody>
        @forelse ($rows as $row)
            <tr>
                <td>{{ $row['user']->name }}</td>
                <td class="text-end">{{ $row['delivered'] }}</td>
                <td class="text-end">{{ $row['failed'] }}</td>
                <td class="text-end">{{ $row['success'] === null ? '—' : $row['success'].'%' }}</td>
                <td class="text-end">{{ number_format($row['kilometers'], 1) }}</td>
                <td class="text-end text-nowrap">{{ $money($row['earned']) }}</td>
                <td class="text-end text-nowrap">{{ $money($row['reimbursed']) }}</td>
                <td class="text-end text-nowrap">{{ $money($row['collected']) }}</td>
                <td class="text-end text-nowrap">{{ $row['rating'] === null ? '—' : '★ '.number_format($row['rating'], 1).' ('.$row['ratings'].')' }}</td>
            </tr>
        @empty
            <tr><td colspan="9" class="text-center">{{ __('Sin transportistas.') }}</td></tr>
        @endforelse
    </tbody>
</table>
