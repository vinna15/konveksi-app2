<x-app-layout>
    <x-slot name="header"><x-page-header title="Monitoring Pesanan" subtitle="Pantau seluruh pesanan (hanya-baca), urut tenggat terdekat." /></x-slot>

    <div class="mb-6 grid grid-cols-2 gap-3 sm:grid-cols-4">
        <x-stat-card :value="$qc['total']" label="Pcs diperiksa QC" hint="Tahun ini" />
        <x-stat-card :value="$qc['lolos']" label="Lolos" :hint="$qc['rasio_lolos'].'%'" />
        <x-stat-card :value="$qc['perbaikan']" label="Perbaikan" />
        <x-stat-card :value="$qc['reject']" label="Reject" :hint="$qc['rasio_reject'].'%'" :tone="$qc['reject'] > 0 ? 'alert' : 'default'" />
    </div>

    <x-card flush>
        <form method="GET" class="flex flex-wrap items-end gap-3 border-b border-brand-line px-5 py-4">
            <div class="w-full sm:w-52"><label class="label" for="q">Cari kode / pelanggan</label><input id="q" name="q" value="{{ request('q') }}" class="field"></div>
            <div class="w-full sm:w-48">
                <label class="label" for="status">Status</label>
                <select id="status" name="status" class="field"><option value="">Semua</option>
                    @foreach (\App\Models\Order::STATUS_LABEL as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach
                </select>
            </div>
            <div class="w-full sm:w-40">
                <label class="label" for="jenis">Jenis</label>
                <select id="jenis" name="jenis" class="field"><option value="">Semua</option>
                    <option value="po_penuh" @selected(request('jenis') === 'po_penuh')>PO Penuh</option>
                    <option value="makloon" @selected(request('jenis') === 'makloon')>Makloon</option>
                </select>
            </div>
            <button class="btn-secondary">Terapkan</button>
        </form>
        @if ($orders->isEmpty())
            <x-empty text="Tidak ada pesanan." />
        @else
            <div class="overflow-x-auto">
                <table class="tbl">
                    <thead><tr><th>Tenggat</th><th>Kode</th><th>Pelanggan</th><th>Jenis</th><th class="num">Jumlah</th><th>Status</th><th>Pembayaran</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($orders as $o)
                        <tr>
                            <td>{{ $o->tanggal_tenggat?->translatedFormat('d M Y') ?? '-' }} @if ($o->deadlineDekat())<x-badge tone="danger">dekat</x-badge>@endif</td>
                            <td class="tabular font-medium text-brand-ink">{{ $o->kode_order }}</td>
                            <td>{{ $o->customer?->nama }}</td><td>{{ $o->jenisLabel() }}</td>
                            <td class="num">{{ $o->jumlah_total }} pcs</td>
                            <td><x-status-badge group="order" :value="$o->status_order" :label="$o->statusLabel()" /></td>
                            <td><x-status-badge group="payment" :value="$o->status_pembayaran" :label="$o->paymentLabel()" /></td>
                            <td class="text-right"><a href="{{ route('owner.monitoring.show', $o) }}" class="btn-secondary btn-sm">Detail</a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-brand-line px-5 py-3">{{ $orders->links() }}</div>
        @endif
    </x-card>
</x-app-layout>