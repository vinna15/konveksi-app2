@php
    // Langkah berikutnya yang menunggu tindakan pelanggan
    $aksi = [];
    $mockupMenunggu = $order->isPo() && $order->designs->where('tipe_file', 'mockup_po')->where('status_desain', 'menunggu_review')->isNotEmpty();
    if ($mockupMenunggu) {
        $aksi[] = ['Review & ACC Desain', route('customer.designs.index', $order), 'Mockup terbaru menunggu keputusan Anda.'];
    }
    if (! $order->isPo() && $order->status_order === 'revisi') {
        $aksi[] = ['Unggah Perbaikan File', route('customer.designs.index', $order), 'Admin meminta perbaikan file desain.'];
    }
    if (! $order->isPo() && $order->status_order === 'layak_teknis') {
        $aksi[] = ['Review & ACC File', route('customer.designs.index', $order), 'Admin menyatakan file layak teknis. Keputusan ACC final ada pada Anda.'];
    }
    if ($order->sudahAccDesain() && ! $order->sudahDeal()) {
        $aksi[] = ['Menunggu Deal', route('customer.designs.index', $order), 'Desain sudah di-ACC. Admin akan mencatat Deal (harga, tenggat, pengiriman) bersama Anda.'];
    }
    if ($order->sudahDeal() && ! $order->sudahDpTerpenuhi() && ! in_array($order->status_order, ['selesai', 'batal'])) {
        $aksi[] = ['Konfirmasi Pembayaran DP', route('customer.payments.index', $order), 'Deal tercatat. DP minimal '.\App\Support\Format::rupiah($order->hitungDPMinimal()).'.'];
    }
    if ($order->sampleMenungguReview()) {
        $aksi[] = ['Review Sample', route('customer.samples.show', $order), 'Sample menunggu keputusan Anda.'];
    }
    if ($order->status_order === 'dikirim') {
        $aksi[] = ['Konfirmasi Penerimaan', '#konfirmasi-terima', 'Pesanan dikirim'.($order->info_resi_kurir ? ' ('.$order->ekspedisi.' '.$order->info_resi_kurir.')' : '').'. Konfirmasi setelah barang Anda terima.'];
    }
    if ($order->sudahQc() && $order->status_pembayaran !== 'lunas' && ! in_array($order->status_order, ['selesai', 'dikirim'])) {
        $aksi[] = ['Bayar Pelunasan', route('customer.payments.index', $order), 'Produk selesai QC. Sisa '.\App\Support\Format::rupiah($order->sisaPelunasan()).'.'];
    }

    // BR-19: informasi kerusakan baru tampil setelah dokumentasi, penyesuaian & tagihan selesai
    $bahanRusak = $order->kerusakanTerlihatPelanggan() ? $order->materials->where('jumlah_rusak', '>', 0) : collect();
@endphp

<x-app-layout>
    <x-slot name="header">
        <x-page-header :title="$order->kode_order" :subtitle="$order->jenisLabel().' · '.$order->ringkasanProduk()">
            <x-slot name="actions">
                <x-status-badge group="order" :value="$order->status_order" :label="$order->statusLabel()" />
                <x-status-badge group="payment" :value="$order->status_pembayaran" :label="$order->paymentLabel()" />
                <a href="{{ route('customer.designs.index', $order) }}" class="btn-secondary btn-sm">Desain</a>
                @if ($order->butuh_sample)<a href="{{ route('customer.samples.show', $order) }}" class="btn-secondary btn-sm">Sample</a>@endif
                <a href="{{ route('customer.payments.index', $order) }}" class="btn-secondary btn-sm">Pembayaran</a>
                @can('update', $order)
                    <a href="{{ route('customer.orders.edit', $order) }}" class="btn-primary btn-sm"><x-icon name="edit" class="h-4 w-4" /> Ubah</a>
                @endcan
            </x-slot>
        </x-page-header>
    </x-slot>

    @if (count($aksi))
        <div class="mb-6 space-y-2">
            @foreach ($aksi as [$label, $url, $ket])
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-brand-steel/30 bg-brand-mist px-5 py-4">
                    <div>
                        <p class="text-sm font-semibold text-brand-navy">{{ $label }}</p>
                        <p class="text-xs text-brand-navy/80">{{ $ket }}</p>
                    </div>
                    @if ($url === '#konfirmasi-terima')
                        <form id="konfirmasi-terima" method="POST" action="{{ route('customer.orders.receive', $order) }}"
                              onsubmit="return confirm('Konfirmasi bahwa pesanan sudah Anda terima?')">
                            @csrf
                            <button class="btn-primary">Pesanan Sudah Diterima</button>
                        </form>
                    @else
                        <a href="{{ $url }}" class="btn-primary">Buka</a>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            @include('partials.order-summary')

            <x-card flush>
                <x-slot name="title">Riwayat Desain</x-slot>
                <div class="overflow-x-auto">
                    <table class="tbl">
                        <thead><tr><th>Versi</th><th>Jenis</th><th>Status</th><th>Catatan</th><th>Berkas</th></tr></thead>
                        <tbody>
                        @forelse ($order->designs as $d)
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

            @if ($bahanRusak->isNotEmpty())
                <x-card>
                    <x-slot name="title">Dokumentasi Kerusakan Bahan</x-slot>
                    <p class="-mt-2 mb-4 text-xs text-slate-500">Ditemukan cacat pada bahan baku. Jumlah produk akhir dan tagihan sudah disesuaikan (lihat rincian di atas).</p>
                    <div class="grid gap-4 sm:grid-cols-2">
                        @foreach ($bahanRusak as $b)
                            <div class="rounded-lg border border-red-200 bg-[#FEE2E2]/40 p-4">
                                @if ($b->fotoKerusakanUrl())
                                    <a href="{{ $b->fotoKerusakanUrl() }}" target="_blank"><img src="{{ $b->fotoKerusakanUrl() }}" alt="Foto kerusakan" class="mb-3 h-40 w-full rounded-lg object-cover"></a>
                                @endif
                                <p class="text-sm font-medium text-brand-ink">{{ $b->nama_bahan }}</p>
                                <p class="text-xs text-slate-600">Jumlah rusak: {{ rtrim(rtrim(number_format($b->jumlah_rusak, 2, ',', '.'), '0'), ',') }} {{ $b->satuan }}</p>
                                <p class="mt-1 text-xs text-slate-600">{{ $b->catatan_kerusakan }}</p>
                            </div>
                        @endforeach
                    </div>
                </x-card>
            @endif

            <x-card flush>
                <x-slot name="title">Riwayat Pembayaran</x-slot>
                <div class="overflow-x-auto">
                    <table class="tbl">
                        <thead><tr><th>Tanggal</th><th>Jenis</th><th>Metode</th><th class="num">Nominal</th><th>Status</th></tr></thead>
                        <tbody>
                        @forelse ($order->payments as $p)
                            <tr>
                                <td>{{ $p->tanggal_bayar->translatedFormat('d M Y H:i') }}</td>
                                <td>{{ $p->jenisLabel() }}</td>
                                <td>{{ $p->metodeLabel() }}</td>
                                <td class="num">@rp($p->nominal_bayar)</td>
                                <td><x-status-badge group="verifikasi" :value="$p->status_verifikasi" :label="$p->statusLabel()" /></td>
                            </tr>
                        @empty
                            <tr><td colspan="5"><x-empty text="Belum ada pembayaran." /></td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </x-card>
        </div>

        <div class="space-y-6">
            @include('partials.order-timeline')

            <x-card>
                <x-slot name="title">Progres Produksi</x-slot>
                @php($tampil = $order->logs->whereIn('tahapan', ['pembuatan_sample', 'revisi_sample', 'acc_sample', 'potong', 'sablon_bordir', 'jahit', 'qc', 'selesai'])->reverse())
                @forelse ($tampil as $log)
                    <div class="mb-3 border-b border-brand-line pb-3 last:mb-0 last:border-0 last:pb-0">
                        <p class="text-sm font-medium text-brand-ink">{{ $log->tahapanLabel() }}</p>
                        <p class="text-xs text-slate-500">{{ $log->created_at->translatedFormat('d M Y H:i') }}</p>
                        @if ($log->tahapan === 'qc')
                            <p class="mt-1 text-xs">Lolos {{ $log->jumlah_lolos }} · Perbaikan {{ $log->jumlah_perbaikan }} · Reject {{ $log->jumlah_reject }}</p>
                        @elseif ($log->keterangan)
                            <p class="mt-1 text-xs text-slate-600">{{ $log->keterangan }}</p>
                        @endif
                        @if ($log->fotoUrl())
                            <a href="{{ $log->fotoUrl() }}" target="_blank"><img src="{{ $log->fotoUrl() }}" alt="Foto progres" class="mt-2 h-28 w-full rounded-lg object-cover"></a>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-slate-500">Belum ada progres produksi.</p>
                @endforelse
            </x-card>
        </div>
    </div>
</x-app-layout>