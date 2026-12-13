@php
    $deal = $order->sudahDeal();
    $jenisTersedia = [];
    if ($deal && ! in_array($order->status_order, ['selesai', 'batal'])) {
        if (! $order->sudahDpLunas()) $jenisTersedia['dp'] = 'DP';
        if ($order->sudahDpLunas()) $jenisTersedia['termin_tambahan'] = 'Termin Tambahan';
        if ($order->sudahQc()) $jenisTersedia['pelunasan'] = 'Pelunasan (pasca-QC)';
    }
    $sisaBisaDibayar = round($order->hitungGrandTotal() - $order->totalPembayaranValid() - $order->totalPembayaranMenunggu(), 2);
@endphp

<x-app-layout>
    <x-slot name="header">
        <x-page-header :title="'Konfirmasi Pembayaran — '.$order->kode_order" subtitle="Unggah bukti transfer untuk DP, termin tambahan, atau pelunasan.">
            <x-slot name="actions"><a href="{{ route('customer.orders.show', $order) }}" class="btn-secondary">Kembali</a></x-slot>
        </x-page-header>
    </x-slot>

    @if (! $deal)
        <div class="mb-6 rounded-lg border border-amber-200 bg-[#FEF3C7] px-4 py-3 text-sm text-[#92400E]">
            Tagihan terbit setelah Deal disimpan pada sesi appointment.
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-card>
                <x-slot name="title">Rincian Tagihan</x-slot>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between"><dt>Biaya produksi massal</dt><dd class="tabular">@rp($order->biaya_produksi)</dd></div>
                    <div class="flex justify-between"><dt>Biaya sample</dt><dd class="tabular">@rp($order->biaya_sample)</dd></div>
                    <div class="flex justify-between"><dt>Ongkos kirim</dt><dd class="tabular">@rp($order->biaya_ongkir)</dd></div>
                    <div class="flex justify-between border-t border-brand-line pt-2 text-base font-semibold text-brand-ink"><dt>Total tagihan akhir</dt><dd class="tabular">@rp($order->hitungGrandTotal())</dd></div>
                    <div class="flex justify-between pt-2"><dt>DP minimal (50% produksi + sample awal)</dt><dd class="tabular">@rp($order->hitungDPMinimal())</dd></div>
                    <div class="flex justify-between"><dt>Pembayaran valid</dt><dd class="tabular">@rp($order->totalPembayaranValid())</dd></div>
                    <div class="flex justify-between"><dt>Menunggu verifikasi</dt><dd class="tabular">@rp($order->totalPembayaranMenunggu())</dd></div>
                    <div class="flex justify-between border-t border-brand-line pt-2 text-base font-semibold text-brand-ink">
                        <dt>{{ $order->sisaPelunasan() < 0 ? 'Kelebihan bayar' : 'Sisa pelunasan' }}</dt><dd class="tabular">@rp(abs($order->sisaPelunasan()))</dd>
                    </div>
                </dl>
                <p class="mt-4 text-xs text-slate-500">Produksi dimulai setelah DP terverifikasi. Penyerahan/pengiriman produk dibuka setelah status pembayaran Lunas.</p>
            </x-card>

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
                                <td>@if ($p->buktiUrl())<a href="{{ $p->buktiUrl() }}" target="_blank" class="text-xs text-brand-steel hover:underline">Lihat</a>@endif</td>
                            </tr>
                        @empty
                            <tr><td colspan="6"><x-empty text="Belum ada pembayaran." /></td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </x-card>
        </div>

        <div>
            @if (count($jenisTersedia) && $sisaBisaDibayar > 0)
                <x-card>
                    <x-slot name="title">Unggah Bukti Bayar</x-slot>
                    <form method="POST" action="{{ route('customer.payments.store', $order) }}" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        <x-form.select name="jenis_pembayaran" label="Jenis pembayaran" required :options="$jenisTersedia" />
                        <x-form.input name="nominal_bayar" label="Nominal (Rp)" type="number" min="1" :max="$sisaBisaDibayar" required
                            :value="! $order->sudahDpLunas() ? $order->hitungDPMinimal() : max(0, $order->sisaPelunasan())"
                            :hint="'Maksimal '.\App\Support\Format::rupiah($sisaBisaDibayar)" />
                        <x-form.select name="metode_bayar" label="Metode" required :options="['transfer_bank' => 'Transfer Bank', 'qris' => 'QRIS']" />
                        <div>
                            <label for="bukti_transfer" class="label">Bukti transfer <span class="text-red-500">*</span></label>
                            <input id="bukti_transfer" name="bukti_transfer" type="file" accept=".jpg,.jpeg,.png,.pdf" required class="field !p-2 text-xs">
                            @error('bukti_transfer')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <button class="btn-primary w-full">Kirim Bukti Pembayaran</button>
                    </form>
                </x-card>
            @elseif ($deal)
                <x-card><p class="text-sm text-slate-600">Tidak ada tagihan yang dapat dibayar saat ini.</p></x-card>
            @endif
        </div>
    </div>
</x-app-layout>