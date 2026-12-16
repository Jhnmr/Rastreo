@if (session('status'))
    <div class="alert alert-success" role="status">{{ session('status') }}</div>
@endif
@if ($errors->any() && ! ($hideErrorSummary ?? false))
    <div class="alert alert-danger" role="alert">{{ __('Revisa los datos marcados.') }} @if ($errors->has('status')) {{ $errors->first('status') }} @endif</div>
@endif
