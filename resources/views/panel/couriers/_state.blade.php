{{-- Estado de un documento. Variable: $item (de CourierCompliance) --}}
@switch($item['state'])
    @case('missing')<span class="badge text-bg-danger">{{ __('Falta') }}</span>@break
    @case('expired')<span class="badge text-bg-danger">{{ __('Venció el :date', ['date' => $item['expires_on']->format('d/m/Y')]) }}</span>@break
    @case('expiring')<span class="badge text-bg-warning">{{ __('Vence el :date', ['date' => $item['expires_on']->format('d/m/Y')]) }}</span>@break
    @case('valid')<span class="badge text-bg-success">{{ __('Vigente hasta el :date', ['date' => $item['expires_on']->format('d/m/Y')]) }}</span>@break
    @default<span class="badge text-bg-light border">{{ __('Sin vencimiento') }}</span>
@endswitch
