@props(['name', 'label' => null, 'type' => 'text', 'value' => null, 'hint' => null, 'required' => false])

@php
    $kunci = str_replace(['[', ']'], ['.', ''], $name);   // harga[12] => harga.12 (kunci galat & old())
    $id = str_replace(['[', ']', '.'], '_', $name);
    $nilai = $type === 'password' ? '' : old($kunci, $value);
@endphp

<div {{ $attributes->only('class') }}>
    @if ($label)
        <label for="{{ $id }}" class="label">{{ $label }}@if ($required)<span class="text-red-500"> *</span>@endif</label>
    @endif
    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" value="{{ $nilai }}"
           {{ $attributes->except('class')->merge(['class' => 'field']) }} @required($required)>
    @if ($hint)<p class="hint">{{ $hint }}</p>@endif
    @error($kunci)<p class="field-error">{{ $message }}</p>@enderror
</div>