@props(['name', 'label', 'checked' => false, 'hint' => null])

@php($kunci = str_replace(['[', ']'], ['.', ''], $name))

<div {{ $attributes->only('class') }}>
    <label class="flex cursor-pointer items-start gap-2.5">
        <input type="hidden" name="{{ $name }}" value="0">
        <input type="checkbox" name="{{ $name }}" value="1" @checked((bool) old($kunci, $checked))
               {{ $attributes->except('class')->merge(['class' => 'mt-0.5 h-4 w-4 rounded border-brand-line text-brand-navy focus:ring-brand-steel/40']) }}>
        <span>
            <span class="text-sm font-medium text-brand-ink">{{ $label }}</span>
            @if ($hint)<span class="hint block">{{ $hint }}</span>@endif
        </span>
    </label>
    @error($kunci)<p class="field-error">{{ $message }}</p>@enderror
</div>