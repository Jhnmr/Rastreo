@extends('layouts.panel')

@section('title', __('Preguntas frecuentes'))

@section('actions')
    <a href="{{ route('panel.help.create') }}" class="btn btn-primary">{{ __('Nueva pregunta') }}</a>
@endsection

@section('content')
<p class="small text-body-secondary">{{ __('Se muestran debajo de las guías: las de clientes en :public y las del equipo en la ayuda del panel.', ['public' => route('help.customer')]) }}</p>
<div class="card">
    <ul class="list-group list-group-flush">
        @forelse ($articles as $article)
            <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
                <span>{{ $article->title }} <span class="badge text-bg-light border">{{ __(\App\Models\HelpArticle::AUDIENCES[$article->audience]) }}</span>
                    @unless ($article->published)<span class="badge text-bg-secondary">{{ __('Oculta') }}</span>@endunless</span>
                <a href="{{ route('panel.help.edit', $article) }}" class="btn btn-sm btn-outline-secondary">{{ __('Editar') }}</a>
            </li>
        @empty
            <li class="list-group-item text-center text-body-secondary py-4">{{ __('Todavía no hay preguntas. Las guías ya explican lo básico; agrega aquí lo propio de tu empresa.') }}</li>
        @endforelse
    </ul>
</div>
@endsection
