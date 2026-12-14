<x-app-layout>
    <div class="space-y-6">
        <x-greeting :nama="auth()->user()->nama"
                    :sub="$kpi['aktif'] > 0 ? 'Anda memiliki '.$kpi['aktif'].' pesanan yang sedang berjalan.' : 'Belum ada pesanan berjalan. Mulai pesanan baru kapan saja.'" />

        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
            <x-quick-action :href="route('customer.orders.create')" icon="plus" label="Buat Pesanan" />
            <x-quick-action :href="route('customer.orders.index')" icon="package" label="Pesanan Saya" />
        </div>

        <x-card>
            <x-slot name="title">Perlu tindakan Anda</x-slot>
            <p class="-mt-2 mb-4 text-xs text-slate-500">Ringkasan tugas pada pesanan Anda. Klik kartu untuk membuka daftar pesanan.</p>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                <x-stat-card :value="$kpi['review_desain']" label="Review desain" hint="Mockup menunggu ACC Anda" :href="route('customer.orders.index')" tone="alert" icon="eye" />
                <x-stat-card :value="$kpi['perbaikan_file']" label="Perbaikan file" hint="Admin meminta file diperbaiki" :href="route('customer.orders.index')" tone="alert" icon="upload" />
                <x-stat-card :value="$kpi['acc_makloon']" label="ACC file Makloon" hint="File layak teknis, tunggu ACC Anda" :href="route('customer.orders.index')" tone="alert" icon="check" />
                <x-stat-card :value="$kpi['bayar_dp']" label="Bayar DP" hint="Unggah bukti transfer" :href="route('customer.orders.index')" tone="alert" icon="wallet" />
                <x-stat-card :value="$kpi['review_sample']" label="Review sample" hint="Sample menunggu keputusan" :href="route('customer.orders.index')" tone="alert" icon="scissors" />
                <x-stat-card :value="$kpi['pelunasan']" label="Pelunasan" hint="Produk selesai QC, lunasi tagihan" :href="route('customer.orders.index')" tone="alert" icon="wallet" />
                <x-stat-card :value="$kpi['bahan_rusak']" label="Info bahan rusak" hint="Lihat bukti kerusakan kain" :href="route('customer.orders.index')" icon="alert" />
                <x-stat-card :value="$kpi['konfirmasi_terima']" label="Konfirmasi terima" hint="Pesanan dikirim, konfirmasi penerimaan" :href="route('customer.orders.index')" tone="alert" icon="package" />
                <x-stat-card :value="$kpi['aktif']" label="Pesanan aktif" hint="Sedang berjalan" :href="route('customer.orders.index')" icon="package" />
            </div>
        </x-card>

        <x-card flush>
            <x-slot name="title">Pesanan terbaru</x-slot>
            <x-slot name="actions"><a href="{{ route('customer.orders.index') }}" class="btn-secondary btn-sm">Lihat semua</a></x-slot>
            @if ($terbaru->isEmpty())
                <x-empty text="Belum ada pesanan." />
            @else
                <div class="overflow-x-auto">
                    <table class="tbl">
                        <thead><tr><th>Kode</th><th>Jenis</th><th>Model</th><th class="num">Jumlah</th><th>Status</th><th>Pembayaran</th><th></th></tr></thead>
                        <tbody>
                        @foreach ($terbaru as $o)
                            <tr>
                                <td class="tabular font-medium text-brand-ink">{{ $o->kode_order }}</td>
                                <td>{{ $o->jenisLabel() }}</td>
                                <td>{{ $o->jenis_produk }}</td>
                                <td class="num">{{ $o->jumlah_total }} pcs</td>
                                <td><x-status-badge group="order" :value="$o->status_order" :label="$o->statusLabel()" /></td>
                                <td><x-status-badge group="payment" :value="$o->status_pembayaran" :label="$o->paymentLabel()" /></td>
                                <td class="text-right"><a href="{{ route('customer.orders.show', $o) }}" class="btn-secondary btn-sm">Detail</a></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>
    </div>
</x-app-layout>