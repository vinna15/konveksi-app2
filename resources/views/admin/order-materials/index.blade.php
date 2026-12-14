<x-app-layout>
    <x-slot name="header">
        <x-page-header :title="'Kebutuhan Bahan — '.$order->kode_order" subtitle="Dicatat Admin setelah Deal dan DP terpenuhi: kain utama dan aksesoris pendukung (kancing, resleting, benang, label, dll).">
            <x-slot name="actions"><a href="{{ route('admin.orders.show', $order) }}" class="btn-secondary">Kembali</a></x-slot>
        </x-page-header>
    </x-slot>

    @error('aksi')<div class="mb-4 rounded-lg bg-[#FEE2E2] px-4 py-3 text-sm text-[#991B1B]">{{ $message }}</div>@enderror

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="xl:col-span-2">
            <x-card flush>
                @if ($order->materials->isEmpty())
                    <x-empty text="Belum ada kebutuhan bahan. Catat kebutuhan setelah Deal dan DP terpenuhi." />
                @else
                    <div class="overflow-x-auto">
                        <table class="tbl">
                            <thead><tr><th>Bahan</th><th>Merek</th><th>Kebutuhan</th><th>Dibeli</th><th>Sisa</th><th>Sumber</th><th>Status</th><th></th></tr></thead>
                            <tbody>
                            @foreach ($order->materials as $m)
                                <tr>
                                    <td class="font-medium text-brand-ink">{{ $m->nama_bahan }}<span class="block text-xs font-normal text-slate-500">{{ $m->kategoriLabel() }}</span></td>
                                    <td>{{ $m->merek_bahan ?? '-' }}</td>
                                    <td>{{ $m->jumlah_kebutuhan + 0 }} {{ $m->satuan }}</td>
                                    <td>{{ $m->sumber_bahan === 'belanja_konveksi' ? ($m->jumlah_dibeli + 0) : '-' }}</td>
                                    <td>{{ $m->sumber_bahan === 'belanja_konveksi' ? ($m->sisaBeli() + 0) : '-' }}</td>
                                    <td>{{ $m->sumberLabel() }}</td>
                                    <td><x-status-badge group="pengadaan" :value="$m->status_pengadaan" :label="$m->statusLabel()" /></td>
                                    <td class="text-right">
                                        @if ($m->jumlah_dibeli <= 0 && $m->jumlah_rusak <= 0)
                                            <form method="POST" action="{{ route('admin.order-materials.destroy', $m) }}" onsubmit="return confirm('Hapus item ini?')">@csrf @method('DELETE')
                                                <button class="btn-secondary btn-sm">Hapus</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-card>
        </div>

        <x-card>
            <x-slot name="title">Tambah Kebutuhan</x-slot>
            @if (! $order->bolehInputBahan())
                <p class="text-sm text-slate-500">Kebutuhan bahan baru dapat dicatat setelah Deal tersimpan dan DP terpenuhi (BR-13).</p>
            @else
            <p class="mb-3 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600">
                Preferensi pelanggan: <strong>{{ $order->preferensi_nama_bahan }}</strong>, merek {{ $order->preferensi_merek_bahan }}. Jumlah (meter/kg) ditentukan Admin.
            </p>
            <form method="POST" action="{{ route('admin.order-materials.store', $order) }}" class="space-y-3">@csrf
                <div>
                    <label class="label" for="material_id">Dari katalog (opsional)</label>
                    <select id="material_id" name="material_id" class="field">
                        <option value="">— Ketik manual —</option>
                        @foreach ($katalog as $k)<option value="{{ $k->id }}">{{ $k->nama_bahan }} ({{ $k->kategoriLabel() }})</option>@endforeach
                    </select>
                </div>
                <x-form.input name="nama_bahan" label="Nama bahan" hint="Kosongkan bila memilih dari katalog." :value="$order->materials->isEmpty() ? $order->preferensi_nama_bahan : ''" />
                <x-form.input name="merek_bahan" label="Merek (opsional)" />
                <x-form.select name="kategori_bahan" label="Kategori" required :options="config('konveksi.kategori_bahan')" />
                <div class="grid grid-cols-2 gap-3">
                    <x-form.input name="jumlah_kebutuhan" label="Jumlah kebutuhan" type="number" step="0.01" min="0.01" required placeholder="12" />
                    <x-form.input name="satuan" label="Satuan" placeholder="meter / kg / pcs" hint="Kosongkan bila dari katalog." />
                </div>
                <x-form.select name="sumber_bahan" label="Sumber" required :options="\App\Models\OrderMaterial::SUMBER_LABEL" />
                <button class="btn-primary w-full">Tambah</button>
            </form>
            @endif
        </x-card>
    </div>
</x-app-layout>