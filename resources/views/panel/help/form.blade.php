@extends('layouts.panel')

@section('title', $article->exists ? $article->title : __('Nueva pregunta'))

@section('actions')
    <a href="{{ route('panel.help.index') }}" class="btn btn-outline-secondary">{{ __('Volver') }}</a>
@endsection

@section('content')
<form method="POST" action="{{ $article->exists ? route('panel.help.update', $article) : route('panel.help.store') }}" class="card card-body" style="max-width: 760px" novalidate>
    @csrf
    @if ($article->exists) @method('PUT') @endif
    <div class="row g-2">
        <div class="col-md-8"><x-field name="title" :label="__('Pregunta')" :value="$article->title" maxlength="160" required /></div>
        <div class="col-md-2"><x-select name="audience" :label="__('Para')" :options="collect(\App\Models\HelpArticle::AUDIENCES)->map(fn ($label) => __($label))" :value="$article->audience" /></div>
        <div class="col-md-2"><x-field name="position" type="number" min="0" max="999" :label="__('Orden')" :value="$article->position ?? 0" /></div>
    </div>
    <x-field name="body" type="textarea" rows="8" :label="__('Respuesta')" :value="$article->body" maxlength="10000" required :help="__('Puedes usar **negrita**, listas con guiones y enlaces [texto](https://...).')" />
    <input type="hidden" name="published" value="0">
    <x-check name="published" :label="__('Publicada')" :checked="$article->published" />
    <div><button type="submit" class="btn btn-primary">{{ __('Guardar') }}</button></div>
</form>
@if ($article->exists)
    <form method="POST" action="{{ route('panel.help.destroy', $article) }}" class="mt-3" data-confirm="{{ __('¿Borrar esta pregunta?') }}">
        @csrf @method('DELETE')
        <button type="submit" class="btn btn-outline-danger">{{ __('Borrar') }}</button>
    </form>
@endif
@endsection
