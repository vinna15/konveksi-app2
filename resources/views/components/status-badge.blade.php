{{-- Badge status pastel. Pakai: <x-status-badge group="order" :value="$order->status_order" :label="$order->statusLabel()" /> --}}
@props(['group', 'value', 'label' => null])

<span {{ $attributes->merge(['class' => 'badge badge-'.\App\Support\Format::tone($group, $value)]) }}>{{ $label ?? str_replace('_', ' ', ucfirst((string) $value)) }}</span>