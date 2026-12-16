@extends('layouts.panel')

@section('title', __('Mis gastos'))

@section('content')
<div style="max-width: 640px">
    <details class="card card-body mb-3" @if ($errors->any()) open @endif>
        <summary class="fw-semibold">{{ __('Registrar un gasto') }}</summary>
        <form method="POST" action="{{ route('panel.expenses.store') }}" enctype="multipart/form-data" class="mt-3" novalidate>
            @csrf
            <div class="row g-2">
                <div class="col-6"><x-field name="day" type="date" :label="__('Fecha')" :value="$settings->today()->toDateString()" :max="$settings->today()->toDateString()" /></div>
                <div class="col-6"><x-select name="category" :label="__('Tipo')" :options="collect(\App\Models\CourierExpense::CATEGORIES)->map(fn ($label) => __($label))" /></div>
                <div class="col-6"><x-field name="amount" type="number" step="0.01" min="1" inputmode="decimal" :label="__('Monto (:currency)', ['currency' => $currency])" required /></div>
                <div class="col-6"><x-field name="description" :label="__('Detalle')" maxlength="255" /></div>
            </div>
            <x-field name="receipt" type="file" :label="__('Foto del comprobante')" accept="image/*" capture="environment" required />
            <button type="submit" class="btn btn-primary">{{ __('Enviar gasto') }}</button>
        </form>
    </details>

    @forelse ($expenses as $expense)
        <div class="card card-body mb-2 small">
            <div class="d-flex justify-content-between gap-2">
                <span class="fw-semibold">{{ $expense->categoryLabel() }} · {{ $expense->currency }} {{ number_format($expense->amount, 2) }}</span>
                <span @class(['badge', 'text-bg-warning' => $expense->status === 'pending', 'text-bg-success' => $expense->status === 'approved', 'text-bg-danger' => $expense->status === 'rejected'])>{{ $expense->statusLabel() }}</span>
            </div>
            <div class="text-body-secondary">{{ $expense->day->format('d/m/Y') }}@if ($expense->description) · {{ $expense->description }}@endif</div>
            @if ($expense->review_note)<div>{{ __('Nota de la oficina: :note', ['note' => $expense->review_note]) }}</div>@endif
        </div>
    @empty
        <div class="card card-body text-center text-body-secondary">{{ __('No has registrado gastos. Guarda la factura y súbela aquí para que te la reembolsen.') }}</div>
    @endforelse
</div>
@endsection
