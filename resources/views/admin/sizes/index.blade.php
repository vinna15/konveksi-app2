<x-app-layout>
    <x-slot name="header">
        <x-page-header title="Standar Ukuran" subtitle="Patokan dimensi (cm) per kategori, model pakaian, dan standar Indonesia / US-EU.">
            <x-slot name="actions"><a href="{{ route('admin.sizes.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Tambah Ukuran</a></x-slot>
        </x-page-header>
    </x-slot>

    @error('aksi')<div class="mb-4 rounded-lg bg-[#FEE2E2] px-4 py-3 text-sm text-[#991B1B]">{{ $message }}</div>@enderror

    <x-card flush>
        <form method="GET" class="flex flex-wrap items-end gap-3 border-b border-brand-line px-5 py-4">
            <div class="w-full sm:w-44">
                <label class="label" for="kategori">Kategori</label>
                <select id="kategori" name="kategori" class="field">
                    <option value="">Semua</option>
                    @foreach (config('konveksi.kategori_produk') as $k => $v)<option value="{{ $k }}" @selected(request('kategori') === $k)>{{ $v }}</option>@endforeach
                </select>
            </div>
            <div class="w-full sm:w-56">
                <label class="label" for="jenis_produk">Model pakaian</label>
                <select id="jenis_produk" name="jenis_produk" class="field">
                    <option value="">Semua model</option>
                    @foreach ($produk as $p)<option value="{{ $p }}" @selected(request('jenis_produk') === $p)>{{ $p }}</option>@endforeach
                </select>
            </div>
            <div class="w-full sm:w-48">
                <label class="label" for="standar">Standar</label>
                <select id="standar" name="standar" class="field">
                    <option value="">Semua</option>
                    @foreach (\App\Models\MasterSize::STANDAR_LABEL as $k => $v)<option value="{{ $k }}" @selected(request('standar') === $k)>{{ $v }}</option>@endforeach
                </select>
            </div>
            <button class="btn-secondary">Terapkan</button>
        </form>

        @if ($sizes->isEmpty())
            <x-empty text="Belum ada standar ukuran." />
        @else
            <div class="overflow-x-auto">
                <table class="tbl">
                    <thead><tr><th>Kategori</th><th>Model</th><th>Standar</th><th>Ukuran</th><th>Dimensi</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($sizes as $s)
                        <tr>
                            <td>{{ $s->kategoriLabel() }}</td>
                            <td class="font-medium text-brand-ink">{{ $s->jenis_produk }}</td>
                            <td>{{ $s->standarLabel() }}</td>
                            <td>{{ $s->nama_ukuran }}</td>
                            <td class="text-xs text-slate-600">
                                @foreach (config('konveksi.dimensi')[$s->kategori_produk] ?? [] as $kolom => $meta)
                                    <span class="block">{{ $meta['label'] }}: @cm($s->{$kolom})</span>
                                @endforeach
                            </td>
                            <td><x-badge :tone="$s->status_aktif ? 'success' : 'neutral'">{{ $s->status_aktif ? 'Aktif' : 'Nonaktif' }}</x-badge></td>
                            <td class="whitespace-nowrap text-right">
                                <a href="{{ route('admin.sizes.edit', $s) }}" class="btn-secondary btn-sm">Ubah</a>
                                <form method="POST" action="{{ route('admin.sizes.toggle', $s) }}" class="inline">@csrf @method('PATCH')
                                    <button class="btn-secondary btn-sm">{{ $s->status_aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                </form>
                                <form method="POST" action="{{ route('admin.sizes.destroy', $s) }}" class="inline"
                                      onsubmit="return confirm('Hapus ukuran {{ $s->jenis_produk }} {{ $s->nama_ukuran }}? Tindakan ini tidak dapat dibatalkan.')">@csrf @method('DELETE')
                                    <button class="btn-secondary btn-sm text-red-700">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-brand-line px-5 py-3">{{ $sizes->links() }}</div>
        @endif
    </x-card>
</x-app-layout>