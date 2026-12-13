@props(['href', 'icon', 'label'])

<a href="{{ $href }}" class="card flex items-center gap-2.5 px-4 py-3 text-sm font-medium text-brand-ink transition hover:border-brand-steel">
    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-brand-mist/60 text-brand-navy">
        <x-icon :name="$icon" class="h-[18px] w-[18px]" />
    </span>
    {{ $label }}
</a>