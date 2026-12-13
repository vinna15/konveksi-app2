@php
    $sample = $order->butuh_sample;
    $sedangSample = $order->status_order === 'pembuatan_sample';
    $produksi = $order->status_order === 'proses_produksi';
    $sudahQc = $order->sudahQc();
@endphp

<x-app-layout>
    <x-slot name="header">
        <x-page-header :title="'Produksi — '.$order->kode_order" :subtitle="$order->customer?->nama.' · '.$order->jumlah_total.' pcs'">
            <x-slot name="actions">
                <x-status-badge group="order" :value="$order->status_order" :label="$order->statusLabel()" />
                <a href="{{ route('admin.orders.show', $order) }}" class="btn-secondary btn-sm">Detail</a>
                @if ($produksi && ! $sudahQc)<a href="{{ route('admin.qc.show', $order) }}" class="btn-primary btn-sm">Input QC</a>@endif
            </x-slot>
        </x-page-header>
    </x-slot>

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            @if ($sample)
                <x-card>
                    <x-slot name="title">Sample 1 pcs</x-slot>
                    @php($logSample = $order->logSampleTerakhir())
                    <p class="text-sm text-slate-600">
                        Revisi gratis terpakai {{ $order->jumlah_revisi_sample }}/{{ config('konveksi.kuota_revisi_sample_gratis') }}.
                        @if ($order->sampleMenungguReview())Menunggu keputusan pelanggan (maks. {{ config('konveksi.batas_konfirmasi_sample_jam') }} jam).@endif
                    </p>

                    @if ($sedangSample && ! $order->sampleMenungguReview())
                        <form method="POST" action="{{ route('admin.production.sample', $order) }}" enctype="multipart/form-data" class="mt-4 space-y-3">@csrf
                            <div><label class="label" for="foto_sample">Foto hasil sample</label><input id="foto_sample" type="file" name="foto_progres" accept=".jpg,.jpeg,.png" class="field" required></div>
                            <x-form.textarea name="keterangan" label="Keterangan" rows="2" />
                            <button class="btn-primary">Unggah Hasil Sample</button>
                        </form>
                    @endif

                    @if ($order->butuhBiayaTambahanSample())
                        <form method="POST" action="{{ route('admin.production.sample-charge', $order) }}" class="mt-5 space-y-3 border-t border-brand-line pt-4">@csrf
                            <p class="text-sm text-[#92400E]">Revisi melebihi kuota gratis ({{ $order->jumlahRevisiBerbayar() }}x berbayar). Catat biaya tambahan sample.</p>
                            <x-form.input name="nominal" label="Biaya tambahan (Rp)" type="number" min="1" required />
                            <button class="btn-secondary">Catat Biaya Tambahan</button>
                        </form>
                    @endif
                </x-card>
            @endif

            @if ($produksi)
                <x-card>
                    <x-slot name="title">Perbarui Tahapan Produksi</x-slot>
                    @if ($sudahQc)
                        <p class="text-sm text-slate-600">QC sudah dicatat. Lanjut ke <a class="font-medium text-brand-steel hover:underline" href="{{ route('admin.shipping.show', $order) }}">Ongkir & Serah Terima</a>.</p>
                    @else
                    <form method="POST" action="{{ route('admin.production.stage', $order) }}" enctype="multipart/form-data" class="grid gap-4 sm:grid-cols-2">@csrf
                        <x-form.select name="tahapan" label="Tahapan" required :options="collect(config('konveksi.tahapan'))->only(['potong', 'sablon_bordir', 'jahit'])->all()" />
                        <div><label class="label" for="foto_progres">Foto progres (opsional)</label><input id="foto_progres" type="file" name="foto_progres" accept=".jpg,.jpeg,.png" class="field"></div>
                        <div class="sm:col-span-2"><x-form.textarea name="keterangan" label="Keterangan" rows="2" /></div>
                        <div class="sm:col-span-2"><button class="btn-primary">Simpan Progres</button></div>
                    </form>
                    @endif
                </x-card>
            @endif

            <x-card>
                <x-slot name="title">Rincian Ukuran</x-slot>
                <div class="overflow-x-auto"><table class="tbl">
                    <thead><tr><th>Ukuran</th><th>Varian</th><th>Dimensi (cm)</th><th class="num">Jumlah</th></tr></thead>
                    <tbody>@foreach ($order->sizes as $s)
                        <tr><td class="font-medium text-brand-ink">{{ $s->ukuran }}</td><td>{{ $s->varian ?? '-' }}</td>
                            <td class="text-xs">LD @cm($s->lingkar_dada) · PB @cm($s->panjang_baju) · PL @cm($s->panjang_lengan)</td><td class="num">{{ $s->jumlah_akhir }}</td></tr>
                    @endforeach</tbody>
                </table></div>
            </x-card>
        </div>

        <x-card>
            <x-slot name="title">Log Tahapan</x-slot>
            @forelse ($order->logs->reverse() as $log)
                <div class="mb-3 border-b border-brand-line pb-3 last:mb-0 last:border-0 last:pb-0">
                    <p class="text-sm font-medium text-brand-ink">{{ $log->tahapanLabel() }}</p>
                    <p class="text-xs text-slate-500">{{ $log->created_at->translatedFormat('d M Y H:i') }} · {{ $log->petugas?->nama }}</p>
                    @if ($log->keterangan)<p class="mt-1 text-xs text-slate-600">{{ $log->keterangan }}</p>@endif
                    @if ($log->fotoUrl())<a href="{{ $log->fotoUrl() }}" target="_blank"><img src="{{ $log->fotoUrl() }}" class="mt-2 h-24 w-full rounded-lg object-cover" alt="Foto progres"></a>@endif
                </div>
            @empty
                <p class="text-sm text-slate-500">Belum ada log.</p>
            @endforelse
        </x-card>
    </div>
</x-app-layout>