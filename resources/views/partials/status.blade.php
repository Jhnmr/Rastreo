{{-- Etiqueta de estado del envío. Variable: $shipment --}}
<span @class(['badge',
    'text-bg-warning' => $shipment->status === 'received',
    'text-bg-primary' => $shipment->status === 'assigned',
    'text-bg-info' => $shipment->status === 'on_the_way',
    'text-bg-danger' => $shipment->status === 'failed',
    'text-bg-dark' => $shipment->status === 'returned',
    'text-bg-success' => $shipment->status === 'delivered',
    'text-bg-secondary' => $shipment->status === 'cancelled',
])>{{ $shipment->statusLabel() }}</span>
