<x-guest-layout>
    <h2 class="text-lg font-semibold text-brand-ink">Daftar Pelanggan</h2>
    <p class="mb-5 mt-1 text-sm text-slate-500">Buat akun untuk memesan produk konveksi dan memantau progresnya.</p>

    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf
        <x-form.input name="name" label="Nama lengkap" required autofocus autocomplete="name" />
        <x-form.input name="no_hp" label="Nomor WhatsApp aktif" type="tel" required placeholder="08xxxxxxxxxx" />
        <x-form.input name="email" label="Email" type="email" required autocomplete="username" />
        <x-form.input name="password" label="Kata sandi" type="password" required autocomplete="new-password" />
        <x-form.input name="password_confirmation" label="Ulangi kata sandi" type="password" required autocomplete="new-password" />

        <button type="submit" class="btn-primary w-full">Daftar</button>
    </form>

    <p class="mt-5 text-center text-sm text-slate-500">
        Belum punya akun? <a href="{{ route('login') }}" class="font-medium text-brand-navy hover:underline">Masuk</a>
    </p>
</x-guest-layout>