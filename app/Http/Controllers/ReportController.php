<?php

namespace App\Http\Controllers;

use App\Services\ReportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Laporan transaksi, modal bahan per jenis, laba bersih, dan kualitas QC (Owner & Admin). */
class ReportController extends Controller
{
    public function index(Request $request, ReportService $laporan): View
    {
        $request->validate([
            'periode' => ['nullable', 'in:minggu_ini,bulan_ini,tahun_ini,custom'],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ]);

        $periode = $request->input('periode', 'bulan_ini');

        [$dari, $sampai] = match ($periode) {
            'minggu_ini' => [now()->startOfWeek(), now()->endOfWeek()],
            'tahun_ini' => [now()->startOfYear(), now()->endOfYear()],
            'custom' => [
                Carbon::parse($request->input('dari', now()->startOfMonth())),
                Carbon::parse($request->input('sampai', now())),
            ],
            default => [now()->startOfMonth(), now()->endOfMonth()],
        };

        return view('reports.index', [
            'periode' => $periode,
            'dari' => $dari,
            'sampai' => $sampai,
            'ringkasan' => $laporan->ringkasan($dari, $sampai),
            'modalPerBahan' => $laporan->modalPerJenisBahan($dari, $sampai),
            'pembayaran' => $laporan->daftarPembayaran($dari, $sampai),
            'belanja' => $laporan->daftarBelanja($dari, $sampai),
        ]);
    }
}