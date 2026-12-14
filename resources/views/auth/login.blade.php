<x-guest-layout>
    <h2 class="text-center text-2xl font-semibold text-brand-ink">Masuk ke akun Anda</h2>

    @if (session('status'))
        <div class="mt-5 rounded-xl bg-[#DCFCE7] px-4 py-3 text-sm text-[#166534]">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="mt-7 space-y-5">
        @csrf
        <x-auth.field name="email" label="Alamat email" type="email" icon="mail" placeholder="Masukkan email Anda" required autofocus autocomplete="username" />
        <x-auth.field name="password" label="Kata sandi" type="password" icon="lock" placeholder="Masukkan kata sandi Anda" required autocomplete="current-password" />

        <div class="flex items-center justify-between">
            <label class="flex items-center gap-2 text-xs text-brand-body">
                <input type="checkbox" name="remember" class="h-4 w-4 rounded border-brand-line text-brand-navy focus:ring-brand-steel/40">
                Ingat saya
            </label>
            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" class="text-xs font-medium text-brand-steel hover:underline">Lupa kata sandi?</a>
            @endif
        </div>

        <button type="submit" class="btn-primary w-full !rounded-xl !py-3 !text-base">Masuk</button>
    </form>

    <p class="mt-7 text-center text-xs text-brand-body">
        Belum punya akun? <a href="{{ route('register') }}" class="font-semibold text-brand-navy hover:underline">Daftar sebagai pelanggan</a>
    </p>
</x-guest-layout>