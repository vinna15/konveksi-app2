@props(['name', 'label' => null, 'value' => null, 'rows' => 3, 'hint' => null, 'required' => false])

@php
    $kunci = str_replace(['[', ']'], ['.', ''], $name);
    $id = str_replace(['[', ']', '.'], '_', $name);
@endphp

<div {{ $attributes->only('class') }}>
    @if ($label)
        <label for="{{ $id }}" class="label">{{ $label }}@if ($required)<span class="text-red-500"> *</span>@endif</label>
    @endif
    <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}"
              {{ $attributes->except('class')->merge(['class' => 'field']) }} @required($required)>{{ old($kunci, $value) }}</textarea>
    @if ($hint)<p class="hint">{{ $hint }}</p>@endif
    @error($kunci)<p class="field-error">{{ $message }}</p>@enderror
</div>