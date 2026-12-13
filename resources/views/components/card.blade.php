{{-- Kartu dengan judul & aksi opsional. Atribut "flush" menghilangkan padding isi (untuk tabel penuh). --}}
@props(['flush' => false])

<div {{ $attributes->merge(['class' => 'card']) }}>
    @isset($title)
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-brand-line px-5 py-4 sm:px-6">
            <h2 class="card-title">{{ $title }}</h2>
            @isset($actions)
                <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
            @endisset
        </div>
    @endisset
    <div class="{{ $flush ? '' : 'card-body' }}">{{ $slot }}</div>
</div>