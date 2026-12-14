<x-app-layout>
    <x-slot name="header">
        <x-page-header title="Laporan" :subtitle="$dari->translatedFormat('d M Y').' — '.$sampai->translatedFormat('d M Y')" />
    </x-slot>

    <div class="mb-6" x-data="{ p: '{{ $periode }}' }">
    <x-card>
        <form method="GET" class="flex flex-wrap items-end gap-3">
            <div class="w-full sm:w-48">
                <label class="label" for="periode">Periode</label>
                <select id="periode" name="periode" x-model="p" class="field">
                    <option value="minggu_ini">Minggu ini</option><option value="bulan_ini">Bulan ini</option>
                    <option value="tahun_ini">Tahun ini</option><option value="custom">Kustom</option>
                </select>
            </div>
            <div x-show="p === 'custom'" x-cloak class="w-full sm:w-44"><label class="label" for="dari">Dari</label><input id="dari" type="date" name="dari" value="{{ $dari->format('Y-m-d') }}" class="field"></div>
            <div x-show="p === 'custom'" x-cloak class="w-full sm:w-44"><label class="label" for="sampai">Sampai</label><input id="sampai" type="date" name="sampai" value="{{ $sampai->format('Y-m-d') }}" class="field"></div>
            <button class="btn-primary">Tampilkan</button>
            @php $unduh = ['periode' => $periode, 'dari' => $dari->format('Y-m-d'), 'sampai' => $sampai->format('Y-m-d')]; @endphp
            <a href="{{ route('reports.pdf', $unduh) }}" class="btn-secondary">Unduh PDF</a>
            <a href="{{ route('reports.excel', $unduh) }}" class="btn-secondary">Unduh Excel</a>
        </form>
    </x-card>
    </div>

    <div class="mb-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <x-stat-card :value="\App\Support\Format::rupiah($ringkasan['omzet'])" label="Omzet" hint="Pembayaran valid" />
        <x-stat-card :value="\App\Support\Format::rupiah($ringkasan['modal'])" label="Modal bahan" />
        <x-stat-card :value="\App\Support\Format::rupiah($ringkasan['laba'])" label="Laba bersih" hint="Omzet - modal" />
        <x-stat-card :value="$ringkasan['qc']['rasio_lolos'].'%'" label="Lolos QC" :hint="$ringkasan['qc']['total'].' pcs diperiksa'" />
    </div>

    <div class="space-y-6">
        <x-card flush>
            <x-slot name="title">Modal per Jenis Bahan</x-slot>
            @if ($modalPerBahan->isEmpty())<x-empty text="Tidak ada belanja bahan pada periode ini." />@else
            <div class="overflow-x-auto"><table class="tbl">
                <thead><tr><th>Bahan</th><th>Kategori</th><th class="num">Item</th><th class="num">Total</th></tr></thead>
                <tbody>@foreach ($modalPerBahan as $r)
                    <tr><td class="font-medium text-brand-ink">{{ $r->nama_bahan }}</td><td>{{ config('konveksi.kategori_bahan')[$r->kategori_bahan] ?? $r->kategori_bahan }}</td>
                        <td class="num">{{ $r->jumlah_item }}</td><td class="num">@rp($r->total)</td></tr>
                @endforeach</tbody>
                <tfoot><tr><td colspan="3" class="px-4 py-2.5 text-right text-xs font-medium">Total</td><td class="num px-4 py-2.5 font-semibold">@rp($modalPerBahan->sum('total'))</td></tr></tfoot>
            </table></div>@endif
        </x-card>

        <x-card flush>
            <x-slot name="title">Transaksi Pembayaran Valid</x-slot>
            @if ($pembayaran->isEmpty())<x-empty text="Tidak ada pembayaran valid." />@else
            <div class="overflow-x-auto"><table class="tbl">
                <thead><tr><th>Tanggal</th><th>Pesanan</th><th>Pelanggan</th><th>Jenis</th><th>Metode</th><th class="num">Nominal</th></tr></thead>
                <tbody>@foreach ($pembayaran as $p)
                    <tr><td>{{ $p->tanggal_bayar->translatedFormat('d M Y') }}</td><td class="tabular">{{ $p->order->kode_order }}</td><td>{{ $p->order->customer?->nama }}</td>
                        <td>{{ $p->jenisLabel() }}</td><td>{{ $p->metodeLabel() }}</td><td class="num">@rp($p->nominal_bayar)</td></tr>
                @endforeach</tbody>
                <tfoot><tr><td colspan="5" class="px-4 py-2.5 text-right text-xs font-medium">Total</td><td class="num px-4 py-2.5 font-semibold">@rp($pembayaran->sum('nominal_bayar'))</td></tr></tfoot>
            </table></div>@endif
        </x-card>

        <x-card flush>
            <x-slot name="title">Rincian Belanja Bahan</x-slot>
            @if ($belanja->isEmpty())<x-empty text="Tidak ada belanja." />@else
            <div class="overflow-x-auto"><table class="tbl">
                <thead><tr><th>Pesanan</th><th>Bahan</th><th>Merek</th><th class="num">Harga beli</th></tr></thead>
                <tbody>@foreach ($belanja as $b)
                    <tr><td class="tabular">{{ $b->order->kode_order }}</td><td>{{ $b->nama_bahan }}</td><td>{{ $b->merek_bahan ?? '-' }}</td><td class="num">@rp($b->biaya_belanja)</td></tr>
                @endforeach</tbody>
            </table></div>@endif
        </x-card>

        <x-card>
            <x-slot name="title">Kualitas QC</x-slot>
            <p class="text-sm text-slate-600">Lolos {{ $ringkasan['qc']['lolos'] }} · Perbaikan {{ $ringkasan['qc']['perbaikan'] }} · Reject {{ $ringkasan['qc']['reject'] }} (rasio reject {{ $ringkasan['qc']['rasio_reject'] }}%)</p>
        </x-card>
    </div>
</x-app-layout>