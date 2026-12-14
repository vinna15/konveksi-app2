<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * Laporan Excel: Ringkasan, Modal per Bahan, Pembayaran, Belanja Bahan.
 * Angka diekspor sebagai angka (bukan teks "Rp ...") agar bisa dijumlah di Excel.
 */
class LaporanExport implements WithMultipleSheets
{
    /** @param array $data keluaran ReportController::data() */
    public function __construct(private array $data) {}

    public function sheets(): array
    {
        $d = $this->data;
        $r = $d['ringkasan'];
        $kategori = config('konveksi.kategori_bahan', []);

        $ringkasan = [
            ['Periode', $d['dari']->format('d/m/Y').' - '.$d['sampai']->format('d/m/Y')],
            ['Omzet (pembayaran valid)', $r['omzet']],
            ['Modal bahan', $r['modal']],
            ['Laba bersih (omzet - modal)', $r['laba']],
            ['Pesanan baru', $r['pesanan_baru']],
            ['Pesanan selesai', $r['pesanan_selesai']],
            ['QC lolos (pcs)', $r['qc']['lolos']],
            ['QC perbaikan (pcs)', $r['qc']['perbaikan']],
            ['QC reject (pcs)', $r['qc']['reject']],
            ['Rasio lolos QC (%)', $r['qc']['rasio_lolos']],
            ['Rasio reject QC (%)', $r['qc']['rasio_reject']],
        ];

        $modal = $d['modalPerBahan']->map(fn ($x) => [
            $x->nama_bahan,
            $kategori[$x->kategori_bahan] ?? $x->kategori_bahan,
            (int) $x->jumlah_item,
            (float) $x->total,
        ])->values()->all();
        $modal[] = ['TOTAL', '', (int) $d['modalPerBahan']->sum('jumlah_item'), (float) $d['modalPerBahan']->sum('total')];

        $bayar = $d['pembayaran']->map(fn ($p) => [
            $p->tanggal_bayar->format('d/m/Y'),
            $p->order->kode_order,
            $p->order->customer?->nama,
            $p->jenisLabel(),
            $p->metodeLabel(),
            (float) $p->nominal_bayar,
        ])->values()->all();
        $bayar[] = ['TOTAL', '', '', '', '', (float) $d['pembayaran']->sum('nominal_bayar')];

        $belanja = $d['belanja']->map(fn ($b) => [
            $b->order->kode_order,
            $b->nama_bahan,
            $b->merek_bahan ?? '-',
            (float) $b->biaya_belanja,
        ])->values()->all();
        $belanja[] = ['TOTAL', '', '', (float) $d['belanja']->sum('biaya_belanja')];

        return [
            new ArraySheet('Ringkasan', ['Keterangan', 'Nilai'], $ringkasan, ['B']),
            new ArraySheet('Modal per Bahan', ['Bahan', 'Kategori', 'Jumlah item', 'Total (Rp)'], $modal, ['D']),
            new ArraySheet('Pembayaran', ['Tanggal', 'Pesanan', 'Pelanggan', 'Jenis', 'Metode', 'Nominal (Rp)'], $bayar, ['F']),
            new ArraySheet('Belanja Bahan', ['Pesanan', 'Bahan', 'Merek', 'Harga beli (Rp)'], $belanja, ['D']),
        ];
    }
}