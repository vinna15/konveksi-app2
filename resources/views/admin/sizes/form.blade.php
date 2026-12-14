@php($edit = $size->exists)

<x-app-layout>
    <x-slot name="header">
        <x-page-header :title="$edit ? 'Ubah Standar Ukuran' : 'Tambah Standar Ukuran'" subtitle="Perubahan master tidak mengubah pesanan lama karena dimensi pesanan disimpan sebagai snapshot." />
    </x-slot>

    <x-card class="max-w-2xl">
        <form method="POST" action="{{ $edit ? route('admin.sizes.update', $size) : route('admin.sizes.store') }}" class="grid gap-5 sm:grid-cols-2"
              x-data="{ kategori: @js(old('kategori_produk', $size->kategori_produk)), model: @js(old('jenis_produk', $size->jenis_produk)), dims: @js(config('konveksi.dimensi')), models: @js(config('konveksi.model_pakaian')) }">
            @csrf
            @if ($edit) @method('PUT') @endif

            <x-form.select name="kategori_produk" label="Kategori produk" required x-model="kategori" x-on:change="model = ''"
                :value="$size->kategori_produk" :options="config('konveksi.kategori_produk')" />
            <div>
                <label class="label" for="jenis_produk">Model pakaian <span class="text-red-500">*</span></label>
                <input id="jenis_produk" name="jenis_produk" x-model="model" list="daftar-model" required maxlength="100" placeholder="Kemeja PDH" class="field">
                <datalist id="daftar-model">
                    <template x-for="m in (models[kategori] || [])" :key="m"><option :value="m"></option></template>
                </datalist>
                @error('jenis_produk')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <x-form.select name="standar_ukuran" label="Standar ukuran" required :value="$size->standar_ukuran" :options="\App\Models\MasterSize::STANDAR_LABEL" />
            <x-form.input name="nama_ukuran" label="Label ukuran" :value="$size->nama_ukuran" required placeholder="M" maxlength="20" />

            {{-- Kolom dimensi menyesuaikan kategori produk --}}
            @foreach (\App\Models\MasterSize::KOLOM_DIMENSI as $kolom)
                <div x-show="dims[kategori] && dims[kategori]['{{ $kolom }}']" x-cloak>
                    <label class="label" for="{{ $kolom }}">
                        <span x-text="dims[kategori] && dims[kategori]['{{ $kolom }}'] ? dims[kategori]['{{ $kolom }}'].label + ' (cm)' : ''"></span>
                        <span class="text-red-500" x-show="dims[kategori] && dims[kategori]['{{ $kolom }}'] && dims[kategori]['{{ $kolom }}'].wajib">*</span>
                    </label>
                    <input id="{{ $kolom }}" name="{{ $kolom }}" type="number" step="0.01" min="0" value="{{ old($kolom, $size->{$kolom}) }}" class="field"
                           :disabled="!(dims[kategori] && dims[kategori]['{{ $kolom }}'])">
                    @error($kolom)<p class="field-error">{{ $message }}</p>@enderror
                </div>
            @endforeach
            <div class="flex items-end"><x-form.checkbox name="status_aktif" label="Aktif (dapat dipilih saat pemesanan)" :checked="$size->status_aktif" /></div>

            <div class="flex justify-end gap-3 sm:col-span-2">
                <a href="{{ route('admin.sizes.index') }}" class="btn-secondary">Batal</a>
                <button class="btn-primary">Simpan</button>
            </div>
        </form>
    </x-card>
</x-app-layout>