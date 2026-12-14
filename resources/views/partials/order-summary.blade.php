{{-- Ringkasan pesanan: info, rincian multi-ukuran (cm), dan tagihan. Butuh $order (relasi sizes dimuat). --}}
@php
    $tampilPelanggan = $tampilPelanggan ?? false;
    $deal = $order->sudahDeal();
@endphp

<x-card>
    <x-slot name="title">Rincian Pesanan</x-slot>

    <dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2 lg:grid-cols-3">
        @if ($tampilPelanggan)
            <div><dt class="hint !mt-0">Pelanggan</dt><dd class="font-medium text-brand-ink">{{ $order->customer?->nama }}<span class="block text-xs font-normal text-slate-500">{{ $order->customer?->no_hp }}</span></dd></div>
        @endif
        <div><dt class="hint !mt-0">Jenis pesanan</dt><dd class="font-medium text-brand-ink">{{ $order->jenisLabel() }}</dd></div>
        <div><dt class="hint !mt-0">Model pakaian</dt><dd class="font-medium text-brand-ink">{{ $order->ringkasanProduk() }}</dd></div>
        <div><dt class="hint !mt-0">Bahan & merek</dt><dd class="font-medium text-brand-ink">{{ $order->preferensi_nama_bahan }}<span class="block text-xs font-normal text-slate-500">{{ $order->preferensi_merek_bahan }}</span></dd></div>
        <div><dt class="hint !mt-0">Warna (maks. 2)</dt><dd class="font-medium text-brand-ink">{{ $order->warna_utama }}@if ($order->warna_kombinasi) + {{ $order->warna_kombinasi }}@endif</dd></div>
        <div><dt class="hint !mt-0">Sample 1 pcs</dt>
            <dd class="font-medium text-brand-ink">{{ $order->butuh_sample ? 'Ya' : 'Tidak' }}
                @if ($order->butuh_sample)<span class="text-xs font-normal text-slate-500">· revisi gratis terpakai {{ $order->jumlah_revisi_sample }}/{{ config('konveksi.kuota_revisi_sample_gratis') }}</span>@endif
            </dd></div>
        <div><dt class="hint !mt-0">Tenggat</dt>
            <dd class="font-medium text-brand-ink">
                {{ $order->tanggal_tenggat?->translatedFormat('d M Y') ?? 'Disepakati saat Deal' }}
                @if ($order->deadlineDekat())<x-badge tone="danger" class="ml-1">&lt; {{ config('konveksi.tenggat_dekat_hari') }} hari</x-badge>@endif
            </dd></div>
        <div><dt class="hint !mt-0">Pengiriman</dt>
            <dd class="font-medium text-brand-ink">{{ $deal ? ($order->metode_pengiriman === 'diantar_kurir' ? 'Diantar kurir / ekspedisi' : 'Ambil sendiri') : 'Ditentukan saat Deal' }}
                @if ($deal && $order->alamat_pengiriman)<span class="block text-xs font-normal text-slate-500">{{ $order->alamat_pengiriman }}</span>@endif
            </dd></div>
        @if ($order->info_resi_kurir)
            <div><dt class="hint !mt-0">Resi</dt><dd class="font-medium text-brand-ink">{{ $order->info_resi_kurir }}</dd></div>
        @endif
    </dl>

    <div class="-mx-5 mt-6 overflow-x-auto sm:-mx-6">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Model</th><th>Standar</th><th>Ukuran</th><th>Varian</th><th>Dimensi</th>
                    <th class="num">Jumlah</th>
                    @if ($deal)<th class="num">Harga satuan</th><th class="num">Subtotal</th>@endif
                </tr>
            </thead>
            <tbody>
                @foreach ($order->sizes as $s)
                    <tr>
                        <td class="font-medium text-brand-ink">{{ $s->model_pakaian }}<span class="block text-xs font-normal text-slate-500">{{ $s->kategoriLabel() }}</span></td>
                        <td>{{ $s->standarLabel() }}</td>
                        <td class="font-medium text-brand-ink">{{ $s->ukuran }}</td>
                        <td>{{ $s->varian ?? '-' }}</td>
                        <td class="text-xs text-slate-600">
                            @foreach ($s->dimensiTampil() as $label => $nilai)
                                <span class="block">{{ $label }}: @cm($nilai)</span>
                            @endforeach
                        </td>
                        <td class="num">
                            {{ $s->jumlah_akhir }}
                            @if ($s->selisihKuantitas() > 0)<span class="block text-xs text-[#991B1B]">awal {{ $s->jumlah_awal }}</span>@endif
                        </td>
                        @if ($deal)
                            <td class="num">@rp($s->harga_satuan)</td>
                            <td class="num">@rp($s->subtotal)</td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="5" class="px-4 py-2.5 text-right text-xs font-medium text-brand-ink">Total</td>
                    <td class="num px-4 py-2.5 font-semibold text-brand-ink">{{ $order->sizes->sum('jumlah_akhir') }} pcs</td>
                    @if ($deal)<td></td><td class="num px-4 py-2.5 font-semibold text-brand-ink">@rp($order->biaya_produksi)</td>@endif
                </tr>
            </tfoot>
        </table>
    </div>

    @if ($deal)
        <div class="mt-6 grid gap-6 border-t border-brand-line pt-5 md:grid-cols-2">
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between"><dt>Biaya produksi massal</dt><dd class="tabular">@rp($order->biaya_produksi)</dd></div>
                <div class="flex justify-between"><dt>Biaya sample</dt><dd class="tabular">@rp($order->biaya_sample)</dd></div>
                <div class="flex justify-between"><dt>Ongkos kirim</dt><dd class="tabular">@rp($order->biaya_ongkir)</dd></div>
                <div class="flex justify-between border-t border-brand-line pt-2 text-base font-semibold text-brand-ink"><dt>Total tagihan akhir</dt><dd class="tabular">@rp($order->hitungGrandTotal())</dd></div>
            </dl>
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between"><dt>Tagihan DP minimal (50% produksi + sample awal)</dt><dd class="tabular">@rp($order->hitungDPMinimal())</dd></div>
                <div class="flex justify-between"><dt>Pembayaran valid</dt><dd class="tabular">@rp($order->totalPembayaranValid())</dd></div>
                <div class="flex justify-between border-t border-brand-line pt-2 text-base font-semibold text-brand-ink">
                    <dt>{{ $order->sisaPelunasan() < 0 ? 'Kelebihan bayar' : 'Sisa pelunasan' }}</dt>
                    <dd class="tabular">@rp(abs($order->sisaPelunasan()))</dd>
                </div>
            </dl>
        </div>
    @else
        <p class="mt-5 rounded-lg bg-slate-50 px-4 py-3 text-xs text-slate-500">
            Harga satuan per ukuran, biaya sample, dan tenggat dikunci saat Admin mencatat Deal. Spesifikasi di atas masih dapat diubah sebelum Deal dan menjadi read-only sesudahnya.
        </p>
    @endif
</x-card>