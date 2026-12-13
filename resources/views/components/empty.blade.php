@props(['text' => 'Belum ada data.'])

<div class="flex flex-col items-center justify-center px-4 py-10 text-center">
    <span class="flex h-10 w-10 items-center justify-center rounded-full bg-slate-100 text-slate-400">
        <x-icon name="file" />
    </span>
    <p class="mt-3 text-sm text-slate-500">{{ $text }}</p>
    {{ $slot }}
</div>