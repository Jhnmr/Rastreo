@props(['name', 'label', 'type' => 'text', 'value' => null, 'help' => null])
@php
    $id = $attributes->get('id', 'f-'.str_replace(['[', ']', '.'], '-', $name));
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $error = $errors->first($key);
@endphp
<div class="mb-3">
    <label for="{{ $id }}" class="form-label">{{ $label }}</label>
    @if ($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" {{ $attributes->except('id')->class(['form-control', 'is-invalid' => $error]) }}>{{ old($key, $value) }}</textarea>
    @else
        <input type="{{ $type }}" id="{{ $id }}" name="{{ $name }}" @if ($type !== 'file') value="{{ old($key, $value) }}" @endif
            {{ $attributes->except('id')->class(['form-control', 'is-invalid' => $error]) }}>
    @endif
    @if ($error)
        <div class="invalid-feedback">{{ $error }}</div>
    @endif
    @if ($help)
        <div class="form-text">{{ $help }}</div>
    @endif
</div>
