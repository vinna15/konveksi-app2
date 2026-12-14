<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Konveksi') }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=poppins:400,500,600,700|inter:400,500,600&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white">
{{-- Dua panel: sisi kiri bernuansa palet (judul + tagline), sisi kanan kartu form. --}}
<div class="min-h-screen p-3 sm:p-5">
    <div class="relative flex min-h-[calc(100vh-1.5rem)] flex-col overflow-hidden rounded-3xl sm:min-h-[calc(100vh-2.5rem)] lg:flex-row lg:items-center"
         style="background:
            radial-gradient(48rem 32rem at 8% 100%, rgba(211,235,249,.28), transparent 62%),
            radial-gradient(36rem 28rem at 70% -10%, rgba(211,235,249,.16), transparent 60%),
            linear-gradient(135deg, #1A435A 0%, #2A6482 55%, #4987A4 100%);">

        {{-- Hiasan lembut (murni CSS, tanpa gambar) --}}
        <div class="pointer-events-none absolute -bottom-24 -left-24 h-80 w-80 rounded-full border border-white/10"></div>
        <div class="pointer-events-none absolute -bottom-10 -left-10 h-52 w-52 rounded-full border border-white/10"></div>
        <div class="pointer-events-none absolute -right-24 top-1/3 h-72 w-72 rounded-full bg-white/5"></div>

        {{-- Panel kiri --}}
        <div class="relative z-10 px-6 pb-2 pt-7 sm:px-10 sm:pt-9 lg:flex lg:w-1/2 lg:flex-col lg:self-stretch lg:px-14 lg:pb-12">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/15 text-sm font-semibold text-white ring-1 ring-white/25">KV</div>
                <span class="text-lg font-semibold tracking-tight text-white">{{ config('app.name', 'Konveksi') }}</span>
            </div>

            <div class="mt-8 lg:my-auto lg:mt-0">
                <h1 class="max-w-lg text-3xl font-bold leading-tight text-white sm:text-4xl lg:text-5xl lg:leading-[1.15]">
                    Setiap pesanan besar dimulai dari satu ukuran
                </h1>
                <p class="mt-3 text-base text-brand-mist/90 sm:mt-4 sm:text-lg">Masuk dan lanjutkan pekerjaan Anda.</p>
                <p class="mt-6 hidden max-w-md text-xs text-brand-mist/70 lg:block">Manajemen pesanan &amp; kebutuhan bahan baku konveksi.</p>
            </div>
        </div>

        {{-- Panel kanan: kartu form --}}
        <div class="relative z-10 flex flex-1 items-center justify-center px-4 py-8 sm:px-8 lg:w-1/2 lg:flex-none lg:justify-center lg:px-14">
            <div class="w-full max-w-md rounded-3xl bg-[#EEF7FC] p-6 shadow-2xl shadow-black/20 ring-1 ring-white/60 sm:p-9">
                {{ $slot }}
            </div>
        </div>
    </div>
</div>
</body>
</html>