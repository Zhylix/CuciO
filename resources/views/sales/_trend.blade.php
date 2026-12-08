@php
    $variant = ['up' => 'success', 'down' => 'danger', 'same' => 'neutral'][$trend] ?? 'neutral';
    $arrow = ['up' => '▲', 'down' => '▼', 'same' => '='][$trend] ?? '=';
@endphp
<x-badge :variant="$variant" size="sm">{{ $arrow }} {{ __('sales.'.$trend) }}@if($percent !== null) ({{ $percent > 0 ? '+' : '' }}{{ $percent }}%)@endif</x-badge>
