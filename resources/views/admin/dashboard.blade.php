<x-app-layout>
    <div class="space-y-6">
        <x-greeting :nama="auth()->user()->nama"
            :sub="($kpi['verifikasi'] + $kpi['jadwal'] + $kpi['desain']) > 0
                ? 'Ada '.($kpi['verifikasi'] + $kpi['jadwal'] + $kpi['desain']).' tugas menunggu: desain, jadwal, atau verifikasi pembayaran.'
                : 'Semua antrean tugas utama sudah bersih.'" />

        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
            <x-quick-action :href="route('admin.orders.index')" icon="package" label="Pesanan" />
            <x-quick-action :href="route('admin.orders.create')" icon="plus" label="Order Manual" />
            <x-quick-action :href="route('admin.shopping.index')" icon="cart" label="Belanja Bahan" />
            <x-quick-action :href="route('admin.payments.index')" icon="wallet" label="Pembayaran" />
            <x-quick-action :href="route('reports.index')" icon="chart" label="Laporan" />
        </div>

        <x-card>
            <x-slot name="title">Perlu dikerjakan</x-slot>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                <x-stat-card :value="$kpi['verifikasi']" label="Verifikasi bayar" hint="Bukti transfer menunggu cek" :href="route('admin.payments.index')" tone="alert" icon="wallet" />
                <x-stat-card :value="$kpi['desain']" label="Kerja desain" hint="Mockup / cek file / revisi" :href="route('admin.orders.index', ['status' => 'menunggu_desain'])" tone="alert" icon="palette" />
                <x-stat-card :value="$kpi['jadwal']" label="Konfirmasi jadwal" hint="Appointment menunggu respon" :href="route('admin.appointments.index')" icon="calendar" />
                <x-stat-card :value="$kpi['deal']" label="Deal belum disimpan" hint="Appointment sudah dikonfirmasi" :href="route('admin.appointments.index')" icon="check" />
                <x-stat-card :value="$kpi['belanja']" label="Perlu dibeli" hint="Item bahan belum dibelanjakan" :href="route('admin.shopping.index')" tone="alert" icon="cart" />
                <x-stat-card :value="$kpi['sample']" label="Pembuatan sample" hint="Sample sedang berjalan" :href="route('admin.production.index')" icon="scissors" />
                <x-stat-card :value="$kpi['produksi']" label="Dalam produksi" hint="Potong, sablon, jahit" :href="route('admin.production.index')" icon="package" />
                <x-stat-card :value="$kpi['menunggu_qc']" label="Menunggu QC" hint="Jahit selesai, belum diperiksa" :href="route('admin.production.index')" tone="alert" icon="eye" />
                <x-stat-card :value="$kpi['bahan_rusak']" label="Bahan rusak" hint="Perlu tindak lanjut kuantitas" :href="route('admin.orders.index')" tone="alert" icon="alert" />
                <x-stat-card :value="$kpi['deadline']" :label="'Deadline < '.config('konveksi.tenggat_dekat_hari').' hari'" hint="Pesanan mendekati tenggat" :href="route('admin.orders.index')" tone="alert" icon="clock" />
            </div>
        </x-card>

        <x-card flush>
            <x-slot name="title">Antrean tenggat terdekat</x-slot>
            @if ($antrean->isEmpty())
                <x-empty text="Belum ada pesanan dengan tenggat." />
            @else
                <div class="overflow-x-auto">
                    <table class="tbl">
                        <thead><tr><th>Tenggat</th><th>Kode</th><th>Pelanggan</th><th>Model</th><th class="num">Jumlah</th><th>Status</th><th></th></tr></thead>
                        <tbody>
                        @foreach ($antrean as $o)
                            <tr>
                                <td>
                                    {{ $o->tanggal_tenggat->translatedFormat('d M Y') }}
                                    @if ($o->deadlineDekat())<x-badge tone="danger">&lt; {{ config('konveksi.tenggat_dekat_hari') }} hari</x-badge>@endif
                                </td>
                                <td class="tabular font-medium text-brand-ink">{{ $o->kode_order }}</td>
                                <td>{{ $o->customer?->nama }}</td>
                                <td>{{ $o->jenis_produk }}</td>
                                <td class="num">{{ $o->jumlah_total }} pcs</td>
                                <td><x-status-badge group="order" :value="$o->status_order" :label="$o->statusLabel()" /></td>
                                <td class="text-right"><a href="{{ route('admin.orders.show', $o) }}" class="btn-secondary btn-sm">Buka</a></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>
    </div>
</x-app-layout>