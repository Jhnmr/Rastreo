{{-- Estado de un reclamo. Variable: $claim --}}
<span @class(['badge', 'text-bg-warning' => $claim->status === 'open', 'text-bg-primary' => $claim->status === 'approved',
    'text-bg-danger' => $claim->status === 'rejected', 'text-bg-success' => $claim->status === 'resolved'])>{{ $claim->statusLabel() }}</span>
