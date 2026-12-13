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
<body>
<div class="flex min-h-screen items-center justify-center bg-brand-mist/40 px-4 py-10">
    <div class="w-full max-w-md">
        <div class="mb-6 flex flex-col items-center text-center">
            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-brand-navy text-base font-semibold text-white">KV</div>
            <h1 class="mt-3 text-xl font-semibold text-brand-ink">{{ config('app.name', 'Konveksi') }}</h1>
            <p class="text-xs text-slate-500">Manajemen pesanan & kebutuhan bahan baku</p>
        </div>

        <div class="card card-body">
            {{ $slot }}
        </div>
    </div>
</div>
</body>
</html>