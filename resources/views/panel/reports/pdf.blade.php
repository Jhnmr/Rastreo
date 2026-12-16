<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('Reporte de transportistas') }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #222; }
        h1 { font-size: 16px; margin: 0 0 4px; }
        p { margin: 0 0 12px; color: #555; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border-bottom: 1px solid #ddd; padding: 5px 4px; }
        th { background: #f2f4f7; text-align: left; }
        .text-end { text-align: right; }
        .text-nowrap { white-space: nowrap; }
    </style>
</head>
<body>
    <h1>{{ $name }} · {{ __('Reporte de transportistas') }}</h1>
    <p>{{ __('Del :from al :to', ['from' => $from->format('d/m/Y'), 'to' => $to->format('d/m/Y')]) }} · {{ __('Generado el :date', ['date' => now(config('rastreo.timezone'))->format('d/m/Y H:i')]) }}</p>
    @include('panel.reports._table')
</body>
</html>
