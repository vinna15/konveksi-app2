<x-app-layout>
    <x-slot name="header">
        <x-page-header :title="'Bahan Rusak — '.$order->kode_order" subtitle="Dokumentasikan cacat bahan, lalu sesuaikan kuantitas akhir produk.">
            <x-slot name="actions"><a href="{{ route('admin.orders.show', $order) }}" class="btn-secondary">Kembali</a></x-slot>
        </x-page-header>
    </x-slot>

    <div class="grid gap-6 xl:grid-cols-2">
        <div class="space-y-4">
            @forelse ($order->materials as $m)
                <x-card>
                    <div class="flex items-start justify-between gap-3">
                        <div><p class="font-medium text-brand-ink">{{ $m->nama_bahan }}</p><p class="text-xs text-slate-500">{{ $m->jumlah_kebutuhan }} · {{ $m->sumberLabel() }}</p></div>
                        <x-status-badge group="pengadaan" :value="$m->status_pengadaan" :label="$m->statusLabel()" />
                    </div>
                    @if ($m->rusak())
                        <div class="mt-3 text-sm">
                            @if ($m->fotoKerusakanUrl())<a href="{{ $m->fotoKerusakanUrl() }}" target="_blank"><img src="{{ $m->fotoKerusakanUrl() }}" class="mb-2 h-32 w-full rounded-lg object-cover" alt="Foto kerusakan"></a>@endif
                            <p>Jumlah rusak: <strong>{{ $m->jumlah_rusak }}</strong></p>
                            <p class="text-slate-600">{{ $m->catatan_kerusakan }}</p>
                        </div>
                    @elseif ($order->sudahDeal())
                        <form method="POST" action="{{ route('admin.damage.store', $m) }}" enctype="multipart/form-data" class="mt-4 space-y-3 border-t border-brand-line pt-4">@csrf
                            <div><label class="label">Foto kerusakan (wajib)</label><input type="file" name="foto_kerusakan" accept=".jpg,.jpeg,.png" class="field" required></div>
                            <x-form.input name="jumlah_rusak" label="Jumlah rusak" required placeholder="2 Kg" />
                            <x-form.textarea name="catatan_kerusakan" label="Catatan kerusakan" required rows="2" />
                            <button class="btn-secondary btn-sm">Dokumentasikan Kerusakan</button>
                        </form>
                    @endif
                </x-card>
            @empty
                <x-card><x-empty text="Belum ada item bahan." /></x-card>
            @endforelse
        </div>

        <x-card>
            <x-slot name="title">Sesuaikan Kuantitas Akhir</x-slot>
            <form method="POST" action="{{ route('admin.damage.adjust', $order) }}" class="space-y-4">@csrf
                <div class="overflow-x-auto rounded-lg border border-brand-line">
                    <table class="tbl">
                        <thead><tr><th>Ukuran</th><th>Varian</th><th class="num">Awal</th><th class="w-32">Akhir</th></tr></thead>
                        <tbody>
                        @foreach ($order->sizes as $s)
                            <tr>
                                <td class="font-medium text-brand-ink">{{ $s->ukuran }}</td><td>{{ $s->varian ?? '-' }}</td>
                                <td class="num">{{ $s->jumlah_awal }}</td>
                                <td><input type="number" min="0" max="{{ $s->jumlah_awal }}" name="jumlah_akhir[{{ $s->id }}]" value="{{ old('jumlah_akhir.'.$s->id, $s->jumlah_akhir) }}" class="field text-right"></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="hint">Biaya produksi dan sisa pelunasan dihitung ulang otomatis.</p>
                <button class="btn-primary">Simpan Penyesuaian</button>
            </form>
        </x-card>
    </div>
</x-app-layout>