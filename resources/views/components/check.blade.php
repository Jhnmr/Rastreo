@props(['name', 'label', 'checked' => false, 'value' => '1'])
@php
    $id = $attributes->get('id', 'c-'.str_replace(['[', ']', '.'], '-', $name));
    $isChecked = session()->hasOldInput() ? (string) old($name) === (string) $value : $checked;
@endphp
<div class="form-check mb-2">
    <input type="checkbox" class="form-check-input @error($name) is-invalid @enderror" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}"
        @checked($isChecked) {{ $attributes->except('id') }}>
    <label class="form-check-label" for="{{ $id }}">{{ $label }}</label>
    @error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
