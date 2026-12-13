<x-guest-layout>
    <h2 class="text-lg font-semibold text-brand-ink">Masuk</h2>
    <p class="mb-5 mt-1 text-sm text-slate-500">Gunakan akun Pelanggan, Admin, atau Owner.</p>

    @if (session('status'))
        <div class="mb-4 rounded-lg bg-[#DCFCE7] px-4 py-3 text-sm text-[#166534]">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf
        <x-form.input name="email" label="Email" type="email" required autofocus autocomplete="username" />
        <x-form.input name="password" label="Kata sandi" type="password" required autocomplete="current-password" />

        <div class="flex items-center justify-between">
            <label class="flex items-center gap-2 text-sm text-brand-body">
                <input type="checkbox" name="remember" class="h-4 w-4 rounded border-brand-line text-brand-navy focus:ring-brand-steel/40">
                Ingat saya
            </label>
            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" class="text-sm text-brand-steel hover:underline">Lupa kata sandi?</a>
            @endif
        </div>

        <button type="submit" class="btn-primary w-full">Masuk</button>
    </form>

    <p class="mt-5 text-center text-sm text-slate-500">
        Belum punya akun? <a href="{{ route('register') }}" class="font-medium text-brand-navy hover:underline">Daftar sebagai pelanggan</a>
    </p>
</x-guest-layout>