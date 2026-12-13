@php($edit = $material->exists)

<x-app-layout>
    <x-slot name="header">
        <x-page-header :title="$edit ? 'Ubah Bahan' : 'Tambah Bahan'" />
    </x-slot>

    <x-card class="max-w-2xl">
        <form method="POST" action="{{ $edit ? route('admin.materials.update', $material) : route('admin.materials.store') }}" class="grid gap-5 sm:grid-cols-2">
            @csrf
            @if ($edit) @method('PUT') @endif

            <x-form.input name="nama_bahan" label="Nama bahan" :value="$material->nama_bahan" required class="sm:col-span-2" placeholder="Cotton Combed 30s" />
            <x-form.input name="merek_default" label="Merek default (opsional)" :value="$material->merek_default" placeholder="Knitto" />
            <x-form.select name="kategori_bahan" label="Kategori" required :value="$material->kategori_bahan" :options="config('konveksi.kategori_bahan')" placeholder="Pilih kategori" />
            <x-form.input name="satuan_ukur" label="Satuan ukur" :value="$material->satuan_ukur" required placeholder="Kg, Meter, Yard, Cones, Lusin" />
            <div class="flex items-end"><x-form.checkbox name="status_aktif" label="Aktif (tampil di pilihan pesanan)" :checked="$material->status_aktif" /></div>

            <div class="flex justify-end gap-3 sm:col-span-2">
                <a href="{{ route('admin.materials.index') }}" class="btn-secondary">Batal</a>
                <button class="btn-primary">Simpan</button>
            </div>
        </form>
    </x-card>
</x-app-layout>