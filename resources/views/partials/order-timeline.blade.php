{{-- Timeline progres pesanan. Butuh $order. --}}
<x-card>
    <x-slot name="title">Timeline</x-slot>

    <ol class="relative space-y-4">
        @foreach ($order->timeline() as $langkah)
            <li class="relative flex gap-3">
                @unless ($loop->last)
                    <span class="absolute left-[11px] top-6 h-full w-px bg-brand-line"></span>
                @endunless
                <span class="z-10 flex h-6 w-6 shrink-0 items-center justify-center rounded-full border
                    {{ $langkah['done'] ? 'border-brand-navy bg-brand-navy text-white' : 'border-brand-line bg-white text-transparent' }}">
                    <x-icon name="check" class="h-3.5 w-3.5" />
                </span>
                <div class="-mt-0.5">
                    <p class="text-sm {{ $langkah['done'] ? 'font-medium text-brand-ink' : 'text-slate-500' }}">{{ $langkah['label'] }}</p>
                    @if ($langkah['detail'])
                        <p class="text-xs text-slate-500">{{ $langkah['detail'] }}</p>
                    @endif
                </div>
            </li>
        @endforeach
    </ol>
</x-card>