@php($edit = $size->exists)

<x-app-layout>
    <x-slot name="header">
        <x-page-header :title="$edit ? 'Ubah Standar Ukuran' : 'Tambah Standar Ukuran'" subtitle="Perubahan master tidak mengubah pesanan lama karena dimensi pesanan disimpan sebagai snapshot." />
    </x-slot>

    <x-card class="max-w-2xl">
        <form method="POST" action="{{ $edit ? route('admin.sizes.update', $size) : route('admin.sizes.store') }}" class="grid gap-5 sm:grid-cols-2">
            @csrf
            @if ($edit) @method('PUT') @endif

            <x-form.input name="jenis_produk" label="Model pakaian" :value="$size->jenis_produk" required placeholder="Kemeja PDH" list="daftar-model" />
            <datalist id="daftar-model">
                @foreach (config('konveksi.model_pakaian') as $m)<option value="{{ $m }}">@endforeach
            </datalist>
            <x-form.select name="standar_ukuran" label="Standar ukuran" required :value="$size->standar_ukuran" :options="\App\Models\MasterSize::STANDAR_LABEL" />
            <x-form.input name="nama_ukuran" label="Label ukuran" :value="$size->nama_ukuran" required placeholder="M" maxlength="20" />
            <div></div>
            <x-form.input name="lingkar_dada" label="Lingkar dada (cm)" type="number" step="0.01" :value="$size->lingkar_dada" required />
            <x-form.input name="panjang_baju" label="Panjang baju (cm)" type="number" step="0.01" :value="$size->panjang_baju" required />
            <x-form.input name="panjang_lengan" label="Panjang lengan (cm)" type="number" step="0.01" :value="$size->panjang_lengan" hint="Kosongkan bila tidak relevan." />
            <div class="flex items-end"><x-form.checkbox name="status_aktif" label="Aktif (dapat dipilih saat pemesanan)" :checked="$size->status_aktif" /></div>

            <div class="flex justify-end gap-3 sm:col-span-2">
                <a href="{{ route('admin.sizes.index') }}" class="btn-secondary">Batal</a>
                <button class="btn-primary">Simpan</button>
            </div>
        </form>
    </x-card>
</x-app-layout>