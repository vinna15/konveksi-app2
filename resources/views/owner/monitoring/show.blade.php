<x-app-layout>
    <x-slot name="header">
        <x-page-header :title="$order->kode_order" :subtitle="$order->customer?->nama.' · '.$order->jenisLabel().' · '.$order->ringkasanProduk()">
            <x-slot name="actions">
                <x-status-badge group="order" :value="$order->status_order" :label="$order->statusLabel()" />
                <x-status-badge group="payment" :value="$order->status_pembayaran" :label="$order->paymentLabel()" />
                <a href="{{ route('owner.monitoring.index') }}" class="btn-secondary btn-sm">Kembali</a>
            </x-slot>
        </x-page-header>
    </x-slot>

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            @include('partials.order-summary', ['tampilPelanggan' => true])

            <x-card flush>
                <x-slot name="title">Pembayaran</x-slot>
                <div class="overflow-x-auto"><table class="tbl">
                    <thead><tr><th>Tanggal</th><th>Jenis</th><th>Metode</th><th class="num">Nominal</th><th>Status</th></tr></thead>
                    <tbody>
                    @forelse ($order->payments as $p)
                        <tr><td>{{ $p->tanggal_bayar->translatedFormat('d M Y') }}</td><td>{{ $p->jenisLabel() }}</td><td>{{ $p->metodeLabel() }}</td>
                            <td class="num">@rp($p->nominal_bayar)</td><td><x-status-badge group="verifikasi" :value="$p->status_verifikasi" :label="$p->statusLabel()" /></td></tr>
                    @empty
                        <tr><td colspan="5"><x-empty text="Belum ada pembayaran." /></td></tr>
                    @endforelse
                    </tbody>
                </table></div>
            </x-card>

            <x-card flush>
                <x-slot name="title">Bahan Baku</x-slot>
                <div class="overflow-x-auto"><table class="tbl">
                    <thead><tr><th>Bahan</th><th>Merek</th><th>Jumlah</th><th class="num">Harga beli</th><th>Status</th></tr></thead>
                    <tbody>
                    @forelse ($order->materials as $m)
                        <tr><td class="font-medium text-brand-ink">{{ $m->nama_bahan }}</td><td>{{ $m->merek_bahan ?? '-' }}</td><td>{{ $m->jumlah_kebutuhan + 0 }} {{ $m->satuan }} (dibeli {{ $m->jumlah_dibeli + 0 }})</td>
                            <td class="num">{{ $m->biaya_belanja ? \App\Support\Format::rupiah($m->biaya_belanja) : '-' }}</td>
                            <td><x-status-badge group="pengadaan" :value="$m->status_pengadaan" :label="$m->statusLabel()" /></td></tr>
                    @empty
                        <tr><td colspan="5"><x-empty text="Belum ada bahan." /></td></tr>
                    @endforelse
                    </tbody>
                </table></div>
            </x-card>
        </div>

        <div class="space-y-6">
            @include('partials.order-timeline')
            <x-card>
                <x-slot name="title">Log Produksi</x-slot>
                @forelse ($order->logs->reverse() as $log)
                    <div class="mb-3 border-b border-brand-line pb-3 last:mb-0 last:border-0 last:pb-0">
                        <p class="text-sm font-medium text-brand-ink">{{ $log->tahapanLabel() }}</p>
                        <p class="text-xs text-slate-500">{{ $log->created_at->translatedFormat('d M Y H:i') }} · {{ $log->petugas?->nama }}</p>
                        @if ($log->tahapan === 'qc')<p class="mt-1 text-xs">Lolos {{ $log->jumlah_lolos }} · Perbaikan {{ $log->jumlah_perbaikan }} · Reject {{ $log->jumlah_reject }}</p>@endif
                    </div>
                @empty
                    <p class="text-sm text-slate-500">Belum ada log.</p>
                @endforelse
            </x-card>
        </div>
    </div>
</x-app-layout>