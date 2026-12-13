<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? config('app.name', 'Konveksi') }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=poppins:400,500,600,700|inter:400,500,600,700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
@php($pengguna = auth()->user())
<div x-data="{ buka: false }" class="min-h-screen lg:flex">

    {{-- Latar gelap untuk sidebar mobile --}}
    <div x-show="buka" x-cloak x-transition.opacity @click="buka = false" class="fixed inset-0 z-30 bg-slate-900/40 lg:hidden"></div>

    {{-- Sidebar --}}
    <aside :class="buka ? 'translate-x-0' : '-translate-x-full'"
           class="fixed inset-y-0 left-0 z-40 flex w-64 shrink-0 -translate-x-full flex-col border-r border-brand-line bg-white transition-transform lg:sticky lg:top-0 lg:h-screen lg:translate-x-0">
        <div class="flex items-center gap-3 px-5 pb-4 pt-5">
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-navy text-sm font-semibold text-white">KV</div>
            <div class="min-w-0">
                <p class="truncate text-sm font-semibold text-brand-ink">{{ config('app.name', 'Konveksi') }}</p>
                <p class="flex items-center gap-1.5 text-xs text-slate-500">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>{{ $pengguna->roleLabel() }}
                </p>
            </div>
        </div>

        <nav class="flex-1 space-y-5 overflow-y-auto px-3 pb-4">
            @foreach (\App\Support\Menu::untuk($pengguna) as $grup)
                <div>
                    <p class="mb-1.5 px-3 text-[11px] font-medium uppercase tracking-wide text-slate-400">{{ $grup['judul'] }}</p>
                    <div class="space-y-0.5">
                        @foreach ($grup['items'] as $item)
                            @php($aktif = request()->routeIs(...explode('|', $item['match'])))
                            <a href="{{ route($item['route']) }}" class="nav-link {{ $aktif ? 'nav-link-active' : '' }}">
                                <x-icon :name="$item['icon']" class="h-[18px] w-[18px] shrink-0" />
                                <span class="flex-1 truncate">{{ $item['label'] }}</span>
                                @if ($item['badge'])
                                    <span class="badge badge-warning">{{ $item['badge'] }}</span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </nav>

        <div class="border-t border-brand-line p-3">
            <div class="flex items-center gap-3 rounded-lg px-2 py-1.5">
                <div class="flex h-9 w-9 items-center justify-center rounded-full bg-brand-mist text-xs font-semibold text-brand-navy">{{ $pengguna->inisial() }}</div>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-medium text-brand-ink">{{ $pengguna->nama }}</p>
                    <p class="truncate text-xs text-slate-500">{{ $pengguna->email }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" title="Keluar" class="rounded-lg p-2 text-slate-500 hover:bg-red-50 hover:text-red-700">
                        <x-icon name="logout" class="h-[18px] w-[18px]" />
                    </button>
                </form>
            </div>
        </div>
    </aside>

    {{-- Konten --}}
    <div class="min-w-0 flex-1">
        <header class="sticky top-0 z-20 flex h-14 items-center gap-3 border-b border-brand-line bg-white/90 px-4 backdrop-blur lg:px-8">
            <button type="button" @click="buka = true" class="rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden" aria-label="Buka menu">
                <x-icon name="menu" />
            </button>
            <p class="text-sm font-medium text-brand-ink">{{ config('app.name', 'Konveksi') }}</p>
            <p class="ml-auto hidden text-xs text-slate-500 sm:block">{{ now()->translatedFormat('l, d F Y') }}</p>
        </header>

        <main class="mx-auto w-full max-w-7xl px-4 py-6 lg:px-8">
            @isset($header)
                <div class="mb-6">{{ $header }}</div>
            @endisset

            @include('partials.flash')

            {{ $slot }}
        </main>
    </div>
</div>
</body>
</html>