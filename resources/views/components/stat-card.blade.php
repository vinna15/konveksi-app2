{{-- Kartu KPI "Perlu dikerjakan" (mengikuti referensi desain). tone: default | alert | ok --}}
@props(['value', 'label', 'hint' => null, 'href' => null, 'tone' => 'default', 'icon' => null])

@php
    $nol = (int) $value === 0 && is_numeric($value);
    $warna = match (true) {
        $tone === 'alert' && ! $nol => 'text-[#991B1B]',
        $nol => 'text-slate-400',
        default => 'text-brand-ink',
    };
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }} @if ($href) href="{{ $href }}" @endif
    {{ $attributes->merge(['class' => 'card block p-4 transition '.($href ? 'hover:border-brand-steel' : '')]) }}>
    <div class="flex items-start justify-between">
        <p class="text-2xl font-bold tabular {{ $warna }}">{{ $value }}</p>
        @if ($icon)
            <x-icon :name="$icon" class="h-5 w-5 text-brand-steel" />
        @endif
    </div>
    <p class="mt-2 text-sm font-medium text-brand-ink">{{ $label }}</p>
    @if ($hint)
        <p class="mt-0.5 text-xs text-slate-500">{{ $nol ? 'Aman, tidak ada.' : $hint }}</p>
    @endif
</{{ $tag }}>