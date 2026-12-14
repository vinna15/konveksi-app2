@php
    $diantar = $order->metode_pengiriman === 'diantar_kurir';
    $lunas = $order->status_pembayaran === 'lunas';
    $selesai = $order->status_order === 'selesai';
    $dikirim = $order->status_order === 'dikirim';
    $perbaikan = $order->perbaikanTersisa();
@endphp

<x-app-layout>
    <x-slot name="header">
        <x-page-header :title="'Ongkir & Serah Terima — '.$order->kode_order" :subtitle="$order->customer?->nama">
            <x-slot name="actions"><a href="{{ route('admin.orders.show', $order) }}" class="btn-secondary">Detail</a></x-slot>
        </x-page-header>
    </x-slot>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="space-y-6">
            <x-card>
                <x-slot name="title">Tagihan</x-slot>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between"><dt>Biaya produksi</dt><dd class="num">@rp($order->biaya_produksi)</dd></div>
                    <div class="flex justify-between"><dt>Biaya sample</dt><dd class="num">@rp($order->biaya_sample)</dd></div>
                    <div class="flex justify-between"><dt>Ongkos kirim</dt><dd class="num">@rp($order->biaya_ongkir)</dd></div>
                    <div class="flex justify-between border-t border-brand-line pt-2 font-semibold text-brand-ink"><dt>Total</dt><dd class="num">@rp($order->hitungGrandTotal())</dd></div>
                    <div class="flex justify-between"><dt>Sudah dibayar (valid)</dt><dd class="num">@rp($order->totalPembayaranValid())</dd></div>
                    <div class="flex justify-between font-semibold text-brand-ink"><dt>Sisa pelunasan</dt><dd class="num">@rp($order->sisaPelunasan())</dd></div>
                </dl>
                <div class="mt-3"><x-status-badge group="payment" :value="$order->status_pembayaran" :label="$order->paymentLabel()" /></div>
            </x-card>

            @if ($order->sudahQc() && ! $selesai && ! $dikirim)
                <x-card>
                    <x-slot name="title">Ongkos Kirim</x-slot>
                    @if ($diantar)
                        <form method="POST" action="{{ route('admin.shipping.ongkir', $order) }}" class="space-y-3">@csrf
                            <x-form.input name="biaya_ongkir" label="Biaya ongkir (Rp)" type="number" min="0" :value="$order->biaya_ongkir" required />
                            <button class="btn-secondary">Simpan Ongkir</button>
                        </form>
                    @else
                        <p class="text-sm text-slate-600">Pelanggan mengambil sendiri. Ongkir tidak diperlukan.</p>
                    @endif
                </x-card>
            @endif
        </div>

        <x-card>
            <x-slot name="title">Serah Terima</x-slot>
            @if ($selesai)
                <div class="rounded-lg bg-[#DCFCE7] px-4 py-3 text-sm text-[#166534]">Pesanan selesai. {{ $order->info_resi_kurir ? $order->ekspedisi.' · Resi: '.$order->info_resi_kurir : '' }}</div>
            @elseif ($dikirim)
                <div class="rounded-lg bg-brand-mist px-4 py-3 text-sm text-brand-navy">Dikirim via {{ $order->ekspedisi }} ({{ $order->info_resi_kurir }}). Menunggu pelanggan mengonfirmasi penerimaan.</div>
            @elseif (! $order->sudahQc())
                <p class="text-sm text-slate-600">Selesaikan QC terlebih dahulu.</p>
            @elseif ($perbaikan > 0)
                <div class="rounded-lg bg-[#FEF3C7] px-4 py-3 text-sm text-[#92400E]">Masih ada <strong>{{ $perbaikan }}</strong> pcs perbaikan. Serah terima terkunci sampai perbaikan 0 — lakukan <a class="font-semibold underline" href="{{ route('admin.qc.show', $order) }}">QC ulang</a>.</div>
            @elseif (! $lunas)
                <div class="rounded-lg bg-[#FEF3C7] px-4 py-3 text-sm text-[#92400E]">Serah terima terkunci sampai status pembayaran <strong>Lunas</strong>. Verifikasi pelunasan di menu Pembayaran.</div>
            @else
                <form method="POST" action="{{ route('admin.shipping.handover', $order) }}" enctype="multipart/form-data" class="space-y-3">@csrf
                    @if ($diantar)
                        <x-form.input name="ekspedisi" label="Ekspedisi / kurir" required placeholder="JNE" />
                        <x-form.input name="info_resi_kurir" label="Nomor resi" required placeholder="1234567890" />
                    @endif
                    <div><label class="label" for="bukti">{{ $diantar ? 'Foto resi / bukti pengiriman' : 'Bukti serah terima (foto / tanda terima)' }} <span class="text-red-500">*</span></label><input id="bukti" type="file" name="bukti" accept=".jpg,.jpeg,.png,.pdf" required class="field">@error('bukti')<p class="field-error">{{ $message }}</p>@enderror</div>
                    <button class="btn-primary" onclick="return confirm('{{ $diantar ? 'Tandai pesanan dikirim?' : 'Tandai pesanan selesai diserahkan?' }}')">{{ $diantar ? 'Kirim Pesanan' : 'Selesaikan Pesanan' }}</button>
                </form>
            @endif
        </x-card>
    </div>
</x-app-layout>