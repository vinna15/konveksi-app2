@php
    $qc = $order->logQcTerakhir();
    $bisaInput = ! $qc || $qc->jumlah_perbaikan > 0; // QC ulang selama masih ada barang perbaikan
    $riwayatQc = $order->logs->where('tahapan', 'qc');
@endphp

<x-app-layout>
    <x-slot name="header">
        <x-page-header :title="'Quality Control — '.$order->kode_order" subtitle="Lolos + perbaikan + reject harus sama dengan total kuantitas akhir.">
            <x-slot name="actions"><a href="{{ route('admin.production.show', $order) }}" class="btn-secondary">Kembali</a></x-slot>
        </x-page-header>
    </x-slot>

    <div class="grid gap-6 lg:grid-cols-2">
        <x-card>
            <x-slot name="title">{{ $qc ? 'QC Ulang' : 'Input Hasil QC' }}</x-slot>
            @if ($qc && ! $bisaInput)
                <div class="rounded-lg bg-[#DCFCE7] px-4 py-3 text-sm text-[#166534]">
                    QC tercatat: lolos {{ $qc->jumlah_lolos }}, perbaikan {{ $qc->jumlah_perbaikan }}, reject {{ $qc->jumlah_reject }}.
                    <a href="{{ route('admin.shipping.show', $order) }}" class="font-semibold underline">Lanjut ke ongkir & serah terima</a>
                </div>
            @elseif ($order->status_order !== 'proses_produksi')
                <p class="text-sm text-slate-600">QC hanya dapat diinput pada tahap produksi.</p>
            @else
                @if ($qc)
                    <div class="mb-4 rounded-lg bg-[#FEF3C7] px-4 py-3 text-sm text-[#92400E]">
                        QC terakhir masih memiliki <strong>{{ $qc->jumlah_perbaikan }}</strong> pcs perbaikan. Serah terima terkunci sampai perbaikan 0. Setelah perbaikan selesai, catat QC ulang (lolos + perbaikan + reject tetap = total akhir).
                    </div>
                @endif
                <form method="POST" action="{{ route('admin.qc.store', $order) }}" enctype="multipart/form-data"
                      x-data="{ a: {{ (int) old('jumlah_lolos', 0) }}, b: {{ (int) old('jumlah_perbaikan', 0) }}, c: {{ (int) old('jumlah_reject', 0) }}, total: {{ $order->sizes->sum('jumlah_akhir') }} }" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-3 gap-3">
                        <div><label class="label" for="jumlah_lolos">Lolos</label><input id="jumlah_lolos" type="number" min="0" name="jumlah_lolos" x-model.number="a" class="field text-right" required></div>
                        <div><label class="label" for="jumlah_perbaikan">Perbaikan</label><input id="jumlah_perbaikan" type="number" min="0" name="jumlah_perbaikan" x-model.number="b" class="field text-right" required></div>
                        <div><label class="label" for="jumlah_reject">Reject</label><input id="jumlah_reject" type="number" min="0" name="jumlah_reject" x-model.number="c" class="field text-right" required></div>
                    </div>
                    @error('jumlah_lolos')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                    <p class="text-sm" :class="(a + b + c) === total ? 'text-[#166534]' : 'text-[#991B1B]'">
                        Jumlah <span x-text="a + b + c"></span> dari <span x-text="total"></span> pcs
                    </p>
                    <x-form.textarea name="keterangan" label="Keterangan" rows="2" />
                    <div><label class="label" for="foto_qc">Foto (opsional)</label><input id="foto_qc" type="file" name="foto_progres" accept=".jpg,.jpeg,.png" class="field"></div>
                    <button class="btn-primary" :disabled="(a + b + c) !== total">Simpan Hasil QC</button>
                </form>
            @endif
        </x-card>

        <x-card flush>
            <x-slot name="title">Riwayat QC</x-slot>
            @forelse ($riwayatQc as $r)
                <div class="border-b border-brand-line px-5 py-3 text-sm last:border-0">
                    <span class="text-xs text-slate-500">{{ $r->created_at->translatedFormat('d M Y H:i') }}</span><br>
                    Lolos {{ $r->jumlah_lolos }} · Perbaikan {{ $r->jumlah_perbaikan }} · Reject {{ $r->jumlah_reject }}
                </div>
            @empty
                <x-empty text="Belum ada hasil QC." />
            @endforelse
        </x-card>

        <x-card>
            <x-slot name="title">Rincian Ukuran</x-slot>
            <div class="overflow-x-auto"><table class="tbl">
                <thead><tr><th>Model</th><th>Ukuran</th><th>Varian</th><th class="num">Jumlah</th></tr></thead>
                <tbody>@foreach ($order->sizes as $s)<tr><td>{{ $s->model_pakaian }}</td><td class="font-medium text-brand-ink">{{ $s->ukuran }}</td><td>{{ $s->varian ?? '-' }}</td><td class="num">{{ $s->jumlah_akhir }}</td></tr>@endforeach</tbody>
                <tfoot><tr><td colspan="3" class="px-4 py-2.5 text-right text-xs font-medium">Total</td><td class="num px-4 py-2.5 font-semibold">{{ $order->sizes->sum('jumlah_akhir') }}</td></tr></tfoot>
            </table></div>
        </x-card>
    </div>
</x-app-layout>