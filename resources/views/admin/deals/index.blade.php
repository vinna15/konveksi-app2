<x-app-layout>
    <x-slot name="header"><x-page-header title="Deal" subtitle="Catat kesepakatan langsung setelah desain di-ACC pelanggan (tanpa appointment)." /></x-slot>

    <div class="space-y-6">
        <x-card flush>
            <x-slot name="title">Siap Dicatat Deal</x-slot>
            @if ($siapDeal->isEmpty())
                <x-empty text="Tidak ada pesanan dengan desain yang sudah di-ACC dan menunggu Deal." />
            @else
                <div class="overflow-x-auto">
                    <table class="tbl">
                        <thead><tr><th>Pesanan</th><th>Pelanggan</th><th>Jenis</th><th>Produk</th><th class="num">Jumlah</th><th></th></tr></thead>
                        <tbody>
                        @foreach ($siapDeal as $o)
                            <tr>
                                <td class="tabular font-medium text-brand-ink">{{ $o->kode_order }}</td>
                                <td>{{ $o->customer?->nama }}</td>
                                <td>{{ $o->jenisLabel() }}</td>
                                <td>{{ $o->jenis_produk }}</td>
                                <td class="num">{{ $o->jumlah_total }}</td>
                                <td class="text-right"><a href="{{ route('admin.deals.show', $o) }}" class="btn-primary btn-sm">Catat Deal</a></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>

        <x-card flush>
            <x-slot name="title">Deal Terbaru</x-slot>
            @if ($sudahDeal->isEmpty())
                <x-empty text="Belum ada Deal tercatat." />
            @else
                <div class="overflow-x-auto">
                    <table class="tbl">
                        <thead><tr><th>Tanggal Deal</th><th>Pesanan</th><th>Pelanggan</th><th>Tenggat</th><th>Pembayaran</th><th></th></tr></thead>
                        <tbody>
                        @foreach ($sudahDeal as $o)
                            <tr>
                                <td>{{ $o->tanggal_deal->translatedFormat('d M Y') }}</td>
                                <td class="tabular font-medium text-brand-ink">{{ $o->kode_order }}</td>
                                <td>{{ $o->customer?->nama }}</td>
                                <td>{{ $o->tanggal_tenggat?->translatedFormat('d M Y') }}</td>
                                <td><x-status-badge group="payment" :value="$o->status_pembayaran" :label="$o->paymentLabel()" /></td>
                                <td class="text-right"><a href="{{ route('admin.orders.show', $o) }}" class="btn-secondary btn-sm">Detail</a></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>
    </div>
</x-app-layout>