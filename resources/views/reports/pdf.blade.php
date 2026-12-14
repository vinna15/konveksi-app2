<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Konveksi</title>
    <style>
        @page { margin: 28px 32px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #1E293B; }
        h1 { font-size: 16px; margin: 0; color: #1A435A; }
        h2 { font-size: 12px; margin: 18px 0 6px; color: #1A435A; border-bottom: 2px solid #4987A4; padding-bottom: 3px; }
        .sub { color: #64748B; margin: 3px 0 12px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #1A435A; color: #fff; text-align: left; padding: 5px 6px; font-size: 9px; }
        td { padding: 5px 6px; border-bottom: 1px solid #E2E8F0; }
        .num { text-align: right; white-space: nowrap; }
        tfoot td { font-weight: bold; background: #F1F5F9; border-top: 1px solid #94A3B8; }
        .kpi td { border: 1px solid #E2E8F0; padding: 8px; width: 25%; vertical-align: top; }
        .kpi .v { font-size: 13px; font-weight: bold; color: #1A435A; }
        .kpi .l { color: #64748B; font-size: 9px; }
        .kosong { color: #64748B; font-style: italic; padding: 6px 0; }
        .foot { margin-top: 18px; color: #64748B; font-size: 8px; }
    </style>
</head>
<body>
    <h1>Laporan Konveksi</h1>
    <div class="sub">Periode {{ $dari->translatedFormat('d M Y') }} — {{ $sampai->translatedFormat('d M Y') }}</div>

    <table class="kpi">
        <tr>
            <td><div class="l">Omzet (pembayaran valid)</div><div class="v">{{ \App\Support\Format::rupiah($ringkasan['omzet']) }}</div></td>
            <td><div class="l">Modal bahan</div><div class="v">{{ \App\Support\Format::rupiah($ringkasan['modal']) }}</div></td>
            <td><div class="l">Laba bersih (omzet − modal)</div><div class="v">{{ \App\Support\Format::rupiah($ringkasan['laba']) }}</div></td>
            <td><div class="l">Lolos QC</div><div class="v">{{ $ringkasan['qc']['rasio_lolos'] }}%</div><div class="l">{{ $ringkasan['qc']['total'] }} pcs diperiksa</div></td>
        </tr>
    </table>
    <p style="margin:6px 0 0;color:#475569;">Pesanan baru {{ $ringkasan['pesanan_baru'] }} · Pesanan selesai {{ $ringkasan['pesanan_selesai'] }}</p>

    <h2>Modal per Jenis Bahan</h2>
    @if ($modalPerBahan->isEmpty())
        <div class="kosong">Tidak ada belanja bahan pada periode ini.</div>
    @else
        <table>
            <thead><tr><th>Bahan</th><th>Kategori</th><th class="num">Item</th><th class="num">Total</th></tr></thead>
            <tbody>
            @foreach ($modalPerBahan as $r)
                <tr><td>{{ $r->nama_bahan }}</td><td>{{ config('konveksi.kategori_bahan')[$r->kategori_bahan] ?? $r->kategori_bahan }}</td>
                    <td class="num">{{ $r->jumlah_item }}</td><td class="num">{{ \App\Support\Format::rupiah($r->total) }}</td></tr>
            @endforeach
            </tbody>
            <tfoot><tr><td colspan="3" class="num">Total</td><td class="num">{{ \App\Support\Format::rupiah($modalPerBahan->sum('total')) }}</td></tr></tfoot>
        </table>
    @endif

    <h2>Transaksi Pembayaran Valid</h2>
    @if ($pembayaran->isEmpty())
        <div class="kosong">Tidak ada pembayaran valid.</div>
    @else
        <table>
            <thead><tr><th>Tanggal</th><th>Pesanan</th><th>Pelanggan</th><th>Jenis</th><th>Metode</th><th class="num">Nominal</th></tr></thead>
            <tbody>
            @foreach ($pembayaran as $p)
                <tr><td>{{ $p->tanggal_bayar->translatedFormat('d M Y') }}</td><td>{{ $p->order->kode_order }}</td><td>{{ $p->order->customer?->nama }}</td>
                    <td>{{ $p->jenisLabel() }}</td><td>{{ $p->metodeLabel() }}</td><td class="num">{{ \App\Support\Format::rupiah($p->nominal_bayar) }}</td></tr>
            @endforeach
            </tbody>
            <tfoot><tr><td colspan="5" class="num">Total</td><td class="num">{{ \App\Support\Format::rupiah($pembayaran->sum('nominal_bayar')) }}</td></tr></tfoot>
        </table>
    @endif

    <h2>Rincian Belanja Bahan</h2>
    @if ($belanja->isEmpty())
        <div class="kosong">Tidak ada belanja.</div>
    @else
        <table>
            <thead><tr><th>Pesanan</th><th>Bahan</th><th>Merek</th><th class="num">Harga beli</th></tr></thead>
            <tbody>
            @foreach ($belanja as $b)
                <tr><td>{{ $b->order->kode_order }}</td><td>{{ $b->nama_bahan }}</td><td>{{ $b->merek_bahan ?? '-' }}</td><td class="num">{{ \App\Support\Format::rupiah($b->biaya_belanja) }}</td></tr>
            @endforeach
            </tbody>
            <tfoot><tr><td colspan="3" class="num">Total</td><td class="num">{{ \App\Support\Format::rupiah($belanja->sum('biaya_belanja')) }}</td></tr></tfoot>
        </table>
    @endif

    <h2>Kualitas QC</h2>
    <p style="margin:0;">Lolos {{ $ringkasan['qc']['lolos'] }} · Perbaikan {{ $ringkasan['qc']['perbaikan'] }} · Reject {{ $ringkasan['qc']['reject'] }}
        (rasio reject {{ $ringkasan['qc']['rasio_reject'] }}%)</p>

    <div class="foot">Dicetak oleh {{ $dicetakOleh }} pada {{ $dicetakPada->translatedFormat('d M Y H:i') }}</div>
</body>
</html>