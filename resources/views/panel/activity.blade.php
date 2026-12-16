@extends('layouts.panel')

@section('title', __('Actividad'))

@section('content')
<div class="card">
    <ul class="list-group list-group-flush small">
        @forelse ($logs as $log)
            <li class="list-group-item d-flex justify-content-between gap-2">
                <span>{{ $log->description }}</span>
                <span class="text-body-secondary text-nowrap">{{ $log->user?->name ?? __('Sistema') }} · {{ $log->created_at->setTimezone($settings->timezone())->format('d/m/Y H:i') }}</span>
            </li>
        @empty
            <li class="list-group-item text-body-secondary">{{ __('Todavía no hay actividad.') }}</li>
        @endforelse
    </ul>
</div>
<div class="mt-3">{{ $logs->links('pagination::bootstrap-5') }}</div>
@endsection
