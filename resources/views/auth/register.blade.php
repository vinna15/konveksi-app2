<x-guest-layout>
    <h2 class="text-center text-2xl font-semibold text-brand-ink">Buat akun pelanggan</h2>
    <p class="mt-2 text-center text-xs text-slate-500">Pesan produk konveksi dan pantau progresnya.</p>

    <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-4">
        @csrf
        <x-auth.field name="name" label="Nama lengkap" icon="user" placeholder="Nama lengkap Anda" required autofocus autocomplete="name" />
        <x-auth.field name="no_hp" label="Nomor WhatsApp aktif" type="tel" icon="phone" placeholder="08xxxxxxxxxx" required autocomplete="tel" />
        <x-auth.field name="email" label="Alamat email" type="email" icon="mail" placeholder="Masukkan email Anda" required autocomplete="username" />
        <x-auth.field name="password" label="Kata sandi" type="password" icon="lock" placeholder="Buat kata sandi" required autocomplete="new-password" />
        <x-auth.field name="password_confirmation" label="Ulangi kata sandi" type="password" icon="lock" placeholder="Ketik ulang kata sandi" required autocomplete="new-password" />

        <button type="submit" class="btn-primary w-full !rounded-xl !py-3 !text-base">Daftar</button>
    </form>

    <p class="mt-6 text-center text-xs text-brand-body">
        Sudah punya akun? <a href="{{ route('login') }}" class="font-semibold text-brand-navy hover:underline">Masuk</a>
    </p>
</x-guest-layout>