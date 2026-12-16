{{-- Resumen de documentos de un transportista. Variable: $status (ok · warning · blocked) --}}
@switch($status)
    @case('blocked')<span class="badge text-bg-danger">{{ __('Documentos vencidos o faltantes') }}</span>@break
    @case('warning')<span class="badge text-bg-warning">{{ __('Documentos por vencer') }}</span>@break
    @default<span class="badge text-bg-success">{{ __('Documentos al día') }}</span>
@endswitch
