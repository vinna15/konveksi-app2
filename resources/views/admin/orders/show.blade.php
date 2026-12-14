@php
    $st = $order->status_order;
    $mockupMenunggu = $order->isPo() && ! $order->sudahAccDesain();
    $fileMakloonMasuk = ! $order->isPo() && ! $order->sudahAccDesain() && $order->designs->where('tipe_file', 'file_produksi_makloon')->isNotEmpty();
    $bahanRusak = $order->materials->where('jumlah_rusak', '>', 0);
    $sudahQc = $order->sudahQc();
@endphp

<x-app-layout>
    <x-slot name="header">
        <x-page-header :title="$order->kode_order" :subtitle="$order->customer?->nama.' · '.$order->jenisLabel().' · '.$order->ringkasanProduk()">
            <x-slot name="actions">
                <x-status-badge group="order" :value="$st" :label="$order->statusLabel()" />
                <x-status-badge group="payment" :value="$order->status_pembayaran" :label="$order->paymentLabel()" />
                @can('update', $order)<a href="{{ route('admin.orders.edit', $order) }}" class="btn-primary btn-sm"><x-icon name="edit" class="h-4 w-4" /> Ubah</a>@endcan
            </x-slot>
        </x-page-header>
    </x-slot>

    {{-- Menu aksi kontekstual --}}
    <div class="mb-6 flex flex-wrap gap-2">
        <a href="{{ route('admin.designs.index', $order) }}" class="btn-secondary btn-sm">Kerja Desain</a>
        @if ($order->sudahAccDesain() && ! $order->sudahDeal())
            <a href="{{ route('admin.deals.show', $order) }}" class="btn-primary btn-sm">Catat Deal</a>
        @endif
        @if ($order->sudahDeal())
            <a href="{{ route('admin.order-materials.index', $order) }}" class="btn-secondary btn-sm">Kebutuhan Bahan</a>
            <a href="{{ route('admin.damage.index', $order) }}" class="btn-secondary btn-sm">Bahan Rusak</a>
            <a href="{{ route('admin.production.show', $order) }}" class="btn-secondary btn-sm">Produksi</a>
            <a href="{{ route('admin.qc.show', $order) }}" class="btn-secondary btn-sm">QC</a>
            <a href="{{ route('admin.shipping.show', $order) }}" class="btn-secondary btn-sm">Ongkir & Serah Terima</a>
        @endif
    </div>

    @if ($mockupMenunggu || $fileMakloonMasuk)
        <div class="mb-6 rounded-xl border border-brand-steel/30 bg-brand-mist px-5 py-4 text-sm text-brand-navy">
            {{ $order->isPo() ? 'Desainer perlu mengunggah / memperbarui mockup.' : 'File produksi makloon perlu diperiksa kelayakannya.' }}
            <a href="{{ route('admin.designs.index', $order) }}" class="font-semibold underline">Buka Kerja Desain</a>
        </div>
    @endif

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            @include('partials.order-summary', ['tampilPelanggan' => true])

            <x-card flush>
                <x-slot name="title">Riwayat Desain</x-slot>
                <div class="overflow-x-auto">
                    <table class="tbl">
                        <thead><tr><th>Versi</th><th>Jenis</th><th>Status</th><th>Catatan</th><th>Berkas</th></tr></thead>
                        <tbody>
                        @forelse ($order->designs->sortByDesc('created_at') as $d)
                            <tr>
                                <td class="tabular font-medium text-brand-ink">{{ $d->namaVersi() }}</td>
                                <td>{{ $d->tipeLabel() }}<span class="block text-xs text-slate-500">{{ $d->created_at->translatedFormat('d M Y H:i') }}</span></td>
                                <td><x-status-badge group="design" :value="$d->status_desain" :label="$d->statusLabel()" /></td>
                                <td class="max-w-xs text-xs">{{ $d->catatan_revisi ?? '-' }}</td>
                                <td class="text-xs">
                                    @if ($d->url())<a href="{{ $d->url() }}" target="_blank" class="text-brand-steel hover:underline">Buka file</a>@endif
                                    @if ($d->link_eksternal)<a href="{{ $d->link_eksternal }}" target="_blank" rel="noopener" class="block text-brand-steel hover:underline">Tautan Drive</a>@endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5"><x-empty text="Belum ada desain." /></td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </x-card>

            @if ($order->materials->isNotEmpty())
                <x-card flush>
                    <x-slot name="title">Kebutuhan Bahan</x-slot>
                    <div class="overflow-x-auto">
                        <table class="tbl">
                            <thead><tr><th>Bahan</th><th>Merek</th><th>Kebutuhan</th><th>Dibeli</th><th>Sumber</th><th>Status</th></tr></thead>
                            <tbody>
                            @foreach ($order->materials as $m)
                                <tr>
                                    <td class="font-medium text-brand-ink">{{ $m->nama_bahan }}<span class="block text-xs font-normal text-slate-500">{{ $m->kategoriLabel() }}</span></td>
                                    <td>{{ $m->merek_bahan ?? '-' }}</td>
                                    <td>{{ $m->jumlah_kebutuhan + 0 }} {{ $m->satuan }}</td>
                                    <td>{{ $m->sumber_bahan === 'belanja_konveksi' ? ($m->jumlah_dibeli + 0).' '.$m->satuan : '-' }}</td>
                                    <td>{{ $m->sumberLabel() }}</td>
                                    <td><x-status-badge group="pengadaan" :value="$m->status_pengadaan" :label="$m->statusLabel()" /></td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </x-card>
            @endif

            <x-card flush>
                <x-slot name="title">Riwayat Pembayaran</x-slot>
                <div class="overflow-x-auto">
                    <table class="tbl">
                        <thead><tr><th>Tanggal</th><th>Jenis</th><th>Metode</th><th class="num">Nominal</th><th>Status</th><th>Bukti</th></tr></thead>
                        <tbody>
                        @forelse ($order->payments as $p)
                            <tr>
                                <td>{{ $p->tanggal_bayar->translatedFormat('d M Y H:i') }}</td>
                                <td>{{ $p->jenisLabel() }}</td>
                                <td>{{ $p->metodeLabel() }}</td>
                                <td class="num">@rp($p->nominal_bayar)</td>
                                <td><x-status-badge group="verifikasi" :value="$p->status_verifikasi" :label="$p->statusLabel()" /></td>
                                <td class="text-xs">@if ($p->buktiUrl())<a href="{{ $p->buktiUrl() }}" target="_blank" class="text-brand-steel hover:underline">Lihat</a>@else - @endif</td>
                            </tr>
                        @empty
                            <tr><td colspan="6"><x-empty text="Belum ada pembayaran." /></td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </x-card>
        </div>

        <div class="space-y-6">
            @include('partials.order-timeline')

            @if ($order->sudahDeal() && $order->status_pembayaran !== 'lunas')
                <x-card>
                    <x-slot name="title">Catat Pembayaran Langsung</x-slot>
                    <form method="POST" action="{{ route('admin.payments.store', $order) }}" enctype="multipart/form-data" class="space-y-3">@csrf
                        <x-form.select name="jenis_pembayaran" label="Jenis" required :options="\App\Models\Payment::JENIS_LABEL" />
                        <x-form.input name="nominal_bayar" label="Nominal (Rp)" type="number" min="1" required />
                        <x-form.select name="metode_bayar" label="Metode" required :options="\App\Models\Payment::METODE_LABEL" />
                        <div><label class="label" for="bukti_transfer">Bukti (opsional)</label><input id="bukti_transfer" type="file" name="bukti_transfer" class="field"></div>
                        <button class="btn-primary w-full">Catat & Validasi</button>
                    </form>
                </x-card>
            @endif

            <x-card>
                <x-slot name="title">Progres Produksi</x-slot>
                @forelse ($order->logs->reverse() as $log)
                    <div class="mb-3 border-b border-brand-line pb-3 last:mb-0 last:border-0 last:pb-0">
                        <p class="text-sm font-medium text-brand-ink">{{ $log->tahapanLabel() }}</p>
                        <p class="text-xs text-slate-500">{{ $log->created_at->translatedFormat('d M Y H:i') }} · {{ $log->petugas?->nama }}</p>
                        @if ($log->tahapan === 'qc')<p class="mt-1 text-xs">Lolos {{ $log->jumlah_lolos }} · Perbaikan {{ $log->jumlah_perbaikan }} · Reject {{ $log->jumlah_reject }}</p>
                        @elseif ($log->keterangan)<p class="mt-1 text-xs text-slate-600">{{ $log->keterangan }}</p>@endif
                    </div>
                @empty
                    <p class="text-sm text-slate-500">Belum ada progres.</p>
                @endforelse
            </x-card>
        </div>
    </div>
</x-app-layout>