@extends('layouts.panel')

@section('title', __('Mis pagos'))

@section('content')
<div style="max-width: 760px">
    @if ($ratingCount > 0)
        <div class="card card-body mb-3">
            <div class="small text-body-secondary">{{ __('Tu calificación de los clientes') }}</div>
            <div class="fs-4 fw-semibold"><span class="text-warning">★</span> {{ number_format($rating, 1) }} <span class="fs-6 text-body-secondary fw-normal">{{ trans_choice('(:count calificación)|(:count calificaciones)', $ratingCount, ['count' => $ratingCount]) }}</span></div>
            @foreach ($comments as $comment)
                <div class="small mt-1">“{{ $comment->comment }}” <span class="text-body-secondary">· {{ str_repeat('★', $comment->stars) }}</span></div>
            @endforeach
        </div>
    @endif
    @include('panel.pay._statement')
</div>
@endsection
