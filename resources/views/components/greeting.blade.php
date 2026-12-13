{{-- Header sapaan dashboard: latar biru muda #D3EBF9 (aturan 60-30-10) --}}
@props(['nama', 'sub' => null])

<div class="rounded-xl border border-brand-line bg-brand-mist px-5 py-6 sm:px-7">
    <p class="text-xs font-medium uppercase tracking-wide text-brand-navy/70">{{ now()->translatedFormat('l, d F Y') }}</p>
    <h1 class="mt-1 text-xl font-bold text-brand-navy sm:text-2xl">{{ \App\Support\Format::sapaan() }}, {{ $nama }}</h1>
    @if ($sub)
        <p class="mt-1 text-sm text-brand-navy/80">{{ $sub }}</p>
    @endif
    {{ $slot }}
</div>