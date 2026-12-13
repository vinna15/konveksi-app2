<x-app-layout>
    <x-slot name="header"><x-page-header title="Verifikasi Pembayaran" subtitle="Cek bukti transfer, nyatakan valid atau tolak." /></x-slot>

    <div class="space-y-6">
        <x-card flush>
            <x-slot name="title">Menunggu Verifikasi</x-slot>
            @if ($menunggu->isEmpty())
                <x-empty text="Tidak ada pembayaran yang menunggu." />
            @else
                <div class="overflow-x-auto">
                    <table class="tbl">
                        <thead><tr><th>Tanggal</th><th>Pesanan</th><th>Jenis</th><th>Metode</th><th class="num">Nominal</th><th>Bukti</th><th></th></tr></thead>
                        <tbody>
                        @foreach ($menunggu as $p)
                            <tr>
                                <td>{{ $p->tanggal_bayar->translatedFormat('d M Y H:i') }}</td>
                                <td class="tabular font-medium text-brand-ink"><a href="{{ route('admin.orders.show', $p->order) }}">{{ $p->order->kode_order }}</a><span class="block text-xs font-normal text-slate-500">{{ $p->order->customer?->nama }}</span></td>
                                <td>{{ $p->jenisLabel() }}</td><td>{{ $p->metodeLabel() }}</td>
                                <td class="num">@rp($p->nominal_bayar)</td>
                                <td class="text-xs">@if ($p->buktiUrl())<a href="{{ $p->buktiUrl() }}" target="_blank" class="text-brand-steel hover:underline">Lihat bukti</a>@else - @endif</td>
                                <td class="whitespace-nowrap text-right">
                                    <form method="POST" action="{{ route('admin.payments.verify', $p) }}" class="inline">@csrf<input type="hidden" name="status" value="valid"><button class="btn-primary btn-sm">Valid</button></form>
                                    <form method="POST" action="{{ route('admin.payments.verify', $p) }}" class="inline" onsubmit="return confirm('Tolak pembayaran ini?')">@csrf<input type="hidden" name="status" value="ditolak"><button class="btn-secondary btn-sm">Tolak</button></form>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>

        @if ($siapSerah->isNotEmpty())
            <x-card flush>
                <x-slot name="title">Selesai QC — tagih pelunasan & serah terima</x-slot>
                <div class="overflow-x-auto">
                    <table class="tbl">
                        <thead><tr><th>Pesanan</th><th>Pelanggan</th><th>Pembayaran</th><th class="num">Sisa</th><th></th></tr></thead>
                        <tbody>
                        @foreach ($siapSerah as $o)
                            <tr>
                                <td class="tabular font-medium text-brand-ink">{{ $o->kode_order }}</td><td>{{ $o->customer?->nama }}</td>
                                <td><x-status-badge group="payment" :value="$o->status_pembayaran" :label="$o->paymentLabel()" /></td>
                                <td class="num">@rp($o->sisaPelunasan())</td>
                                <td class="text-right"><a href="{{ route('admin.shipping.show', $o) }}" class="btn-secondary btn-sm">Buka</a></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </x-card>
        @endif

        <x-card flush>
            <x-slot name="title">Riwayat Terakhir</x-slot>
            @if ($riwayat->isEmpty())
                <x-empty text="Belum ada riwayat." />
            @else
                <div class="overflow-x-auto">
                    <table class="tbl">
                        <thead><tr><th>Tanggal</th><th>Pesanan</th><th>Jenis</th><th class="num">Nominal</th><th>Status</th></tr></thead>
                        <tbody>
                        @foreach ($riwayat as $p)
                            <tr>
                                <td>{{ $p->tanggal_bayar->translatedFormat('d M Y') }}</td><td class="tabular">{{ $p->order->kode_order }}</td><td>{{ $p->jenisLabel() }}</td>
                                <td class="num">@rp($p->nominal_bayar)</td>
                                <td><x-status-badge group="verifikasi" :value="$p->status_verifikasi" :label="$p->statusLabel()" /></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>
    </div>
</x-app-layout>