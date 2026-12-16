@extends('layouts.panel')

@section('title', __('Gastos de transportistas'))

@section('content')
<ul class="nav nav-pills mb-3 gap-1">
    @foreach (\App\Models\CourierExpense::STATUSES as $key => $label)
        <li class="nav-item"><a href="{{ route('panel.expenses.index', ['estado' => $key]) }}" @class(['nav-link py-1', 'active' => $status === $key])>{{ __($label) }}@if ($key === 'pending') <span class="badge text-bg-light border">{{ $pending }}</span>@endif</a></li>
    @endforeach
</ul>
@forelse ($expenses as $expense)
    <div class="card card-body mb-2">
        <div class="d-flex flex-wrap gap-3">
            <a href="{{ route('panel.expenses.receipt', $expense) }}" target="_blank" rel="noopener"><img src="{{ route('panel.expenses.receipt', $expense) }}" alt="{{ __('Comprobante') }}" class="rounded border" style="height: 88px; width: 88px; object-fit: cover" loading="lazy"></a>
            <div class="flex-grow-1 small">
                <div class="fw-semibold">{{ $expense->user->name }} · {{ $expense->categoryLabel() }} · {{ $expense->currency }} {{ number_format($expense->amount, 2) }}</div>
                <div class="text-body-secondary">{{ $expense->day->format('d/m/Y') }}@if ($expense->description) · {{ $expense->description }}@endif</div>
                @if ($expense->reviewer)<div class="text-body-secondary">{{ __('Revisó :name', ['name' => $expense->reviewer->name]) }}@if ($expense->review_note) · {{ $expense->review_note }}@endif</div>@endif
            </div>
            @if ($expense->status === 'pending')
                <form method="POST" action="{{ route('panel.expenses.review', $expense) }}" class="d-flex flex-wrap gap-2 align-items-start" novalidate>
                    @csrf @method('PUT')
                    <input type="text" name="review_note" maxlength="255" class="form-control form-control-sm" style="width: 14rem" placeholder="{{ __('Nota (obligatoria al rechazar)') }}" aria-label="{{ __('Nota') }}">
                    <button type="submit" name="decision" value="approve" class="btn btn-sm btn-success">{{ __('Aprobar') }}</button>
                    <button type="submit" name="decision" value="reject" class="btn btn-sm btn-outline-danger">{{ __('Rechazar') }}</button>
                </form>
            @endif
        </div>
    </div>
@empty
    <div class="card card-body text-center text-body-secondary">{{ __('No hay gastos en esta lista.') }}</div>
@endforelse
@error('review_note')<div class="alert alert-danger mt-2">{{ $message }}</div>@enderror
<div class="mt-3">{{ $expenses->links('pagination::bootstrap-5') }}</div>
@endsection
