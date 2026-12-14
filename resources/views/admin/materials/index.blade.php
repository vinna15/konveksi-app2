<x-app-layout>
    <x-slot name="header">
        <x-page-header title="Master Katalog Bahan" subtitle="Referensi jenis bahan agar laporan rapi. Merek tetap fleksibel saat pemesanan dan belanja.">
            <x-slot name="actions"><a href="{{ route('admin.materials.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Tambah Bahan</a></x-slot>
        </x-page-header>
    </x-slot>

    @error('aksi')<div class="mb-4 rounded-lg bg-[#FEE2E2] px-4 py-3 text-sm text-[#991B1B]">{{ $message }}</div>@enderror

    <x-card flush>
        <form method="GET" class="flex flex-wrap items-end gap-3 border-b border-brand-line px-5 py-4">
            <div class="w-full sm:w-64"><label class="label" for="q">Cari bahan</label><input id="q" name="q" value="{{ request('q') }}" class="field" placeholder="Cotton Combed"></div>
            <div class="w-full sm:w-56">
                <label class="label" for="kategori">Kategori</label>
                <select id="kategori" name="kategori" class="field">
                    <option value="">Semua kategori</option>
                    @foreach (config('konveksi.kategori_bahan') as $k => $v)<option value="{{ $k }}" @selected(request('kategori') === $k)>{{ $v }}</option>@endforeach
                </select>
            </div>
            <button class="btn-secondary">Terapkan</button>
        </form>

        @if ($materials->isEmpty())
            <x-empty text="Belum ada bahan di katalog." />
        @else
            <div class="overflow-x-auto">
                <table class="tbl">
                    <thead><tr><th>Nama bahan</th><th>Merek default</th><th>Kategori</th><th>Satuan</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($materials as $m)
                        <tr>
                            <td class="font-medium text-brand-ink">{{ $m->nama_bahan }}</td>
                            <td>{{ $m->merek_default ?? '-' }}</td>
                            <td>{{ $m->kategoriLabel() }}</td>
                            <td>{{ $m->satuan_ukur }}</td>
                            <td><x-badge :tone="$m->status_aktif ? 'success' : 'neutral'">{{ $m->status_aktif ? 'Aktif' : 'Nonaktif' }}</x-badge></td>
                            <td class="whitespace-nowrap text-right">
                                <a href="{{ route('admin.materials.edit', $m) }}" class="btn-secondary btn-sm">Ubah</a>
                                <form method="POST" action="{{ route('admin.materials.toggle', $m) }}" class="inline">@csrf @method('PATCH')
                                    <button class="btn-secondary btn-sm">{{ $m->status_aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                </form>
                                <form method="POST" action="{{ route('admin.materials.destroy', $m) }}" class="inline"
                                      onsubmit="return confirm('Hapus bahan {{ $m->nama_bahan }} dari katalog? Tindakan ini tidak dapat dibatalkan.')">@csrf @method('DELETE')
                                    <button class="btn-secondary btn-sm text-red-700">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-brand-line px-5 py-3">{{ $materials->links() }}</div>
        @endif
    </x-card>
</x-app-layout>