<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderMaterial;
use App\Models\Payment;
use App\Models\ProductionLog;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Laporan Owner/Admin.
 * Definisi: omzet = total pembayaran berstatus valid (berdasar tanggal bayar);
 * modal bahan = biaya belanja item sumber 'belanja_konveksi' yang sudah ada pembelian (jumlah_dibeli > 0);
 * laba bersih = omzet - modal bahan.
 */
class ReportService
{
    public function ringkasan(CarbonInterface $dari, CarbonInterface $sampai): array
    {
        $omzet = (float) Payment::where('status_verifikasi', 'valid')
            ->whereBetween('tanggal_bayar', [$dari->copy()->startOfDay(), $sampai->copy()->endOfDay()])
            ->sum('nominal_bayar');

        $modal = (float) $this->queryBelanja($dari, $sampai)->sum('biaya_belanja');
        $qc = $this->kualitasQc($dari, $sampai);

        return [
            'omzet' => $omzet,
            'modal' => $modal,
            'laba' => $omzet - $modal,
            'pesanan_baru' => Order::whereBetween('created_at', [$dari->copy()->startOfDay(), $sampai->copy()->endOfDay()])->count(),
            'pesanan_selesai' => Order::where('status_order', 'selesai')
                ->whereBetween('updated_at', [$dari->copy()->startOfDay(), $sampai->copy()->endOfDay()])->count(),
            'qc' => $qc,
        ];
    }

    /** Pengeluaran modal per jenis bahan. */
    public function modalPerJenisBahan(CarbonInterface $dari, CarbonInterface $sampai): Collection
    {
        return $this->queryBelanja($dari, $sampai)
            ->select('nama_bahan', 'kategori_bahan', DB::raw('COUNT(*) as jumlah_item'), DB::raw('SUM(biaya_belanja) as total'))
            ->groupBy('nama_bahan', 'kategori_bahan')
            ->orderByDesc('total')
            ->get();
    }

    public function daftarPembayaran(CarbonInterface $dari, CarbonInterface $sampai): Collection
    {
        return Payment::with('order.customer')
            ->where('status_verifikasi', 'valid')
            ->whereBetween('tanggal_bayar', [$dari->copy()->startOfDay(), $sampai->copy()->endOfDay()])
            ->orderByDesc('tanggal_bayar')
            ->get();
    }

    public function daftarBelanja(CarbonInterface $dari, CarbonInterface $sampai): Collection
    {
        return $this->queryBelanja($dari, $sampai)->with('order')->orderByDesc('updated_at')->get();
    }

    /** Rasio kualitas dari hasil QC terakhir tiap pesanan yang QC-nya tercatat pada rentang. */
    public function kualitasQc(CarbonInterface $dari, CarbonInterface $sampai): array
    {
        $idTerakhir = ProductionLog::where('tahapan', 'qc')
            ->whereBetween('created_at', [$dari->copy()->startOfDay(), $sampai->copy()->endOfDay()])
            ->select(DB::raw('MAX(id) as id'))
            ->groupBy('order_id')
            ->pluck('id');

        $logs = ProductionLog::whereIn('id', $idTerakhir)->get();

        $lolos = (int) $logs->sum('jumlah_lolos');
        $perbaikan = (int) $logs->sum('jumlah_perbaikan');
        $reject = (int) $logs->sum('jumlah_reject');
        $total = $lolos + $perbaikan + $reject;

        return [
            'lolos' => $lolos,
            'perbaikan' => $perbaikan,
            'reject' => $reject,
            'total' => $total,
            'rasio_lolos' => $total > 0 ? round($lolos / $total * 100, 1) : 0.0,
            'rasio_reject' => $total > 0 ? round($reject / $total * 100, 1) : 0.0,
        ];
    }

    /** Deret bulanan omzet vs modal untuk Chart.js. */
    public function deretBulanan(int $jumlahBulan = 6): array
    {
        $label = [];
        $omzet = [];
        $modal = [];

        for ($i = $jumlahBulan - 1; $i >= 0; $i--) {
            $awal = now()->startOfMonth()->subMonths($i);
            $akhir = $awal->copy()->endOfMonth();

            $label[] = $awal->translatedFormat('M Y');
            $omzet[] = (float) Payment::where('status_verifikasi', 'valid')->whereBetween('tanggal_bayar', [$awal, $akhir])->sum('nominal_bayar');
            $modal[] = (float) $this->queryBelanja($awal, $akhir)->sum('biaya_belanja');
        }

        return compact('label', 'omzet', 'modal');
    }

    protected function queryBelanja(CarbonInterface $dari, CarbonInterface $sampai)
    {
        return OrderMaterial::where('sumber_bahan', 'belanja_konveksi')
            ->where('jumlah_dibeli', '>', 0)
            ->whereBetween('updated_at', [$dari->copy()->startOfDay(), $sampai->copy()->endOfDay()]);
    }
}