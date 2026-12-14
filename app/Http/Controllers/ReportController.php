<?php

namespace App\Http\Controllers;

use App\Exports\LaporanExport;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Laporan transaksi, modal bahan per jenis, laba bersih, dan kualitas QC (Owner & Admin) + unduh PDF/Excel. */
class ReportController extends Controller
{
    public function index(Request $request, ReportService $laporan): View
    {
        return view('reports.index', $this->data($request, $laporan));
    }

    /** Unduh PDF — isi sama dengan layar, mengikuti periode yang dipilih. */
    public function pdf(Request $request, ReportService $laporan): Response
    {
        $data = $this->data($request, $laporan);

        return Pdf::loadView('reports.pdf', $data + [
            'dicetakOleh' => $request->user()->nama,
            'dicetakPada' => now(),
        ])->setPaper('a4', 'portrait')
            ->setOption(['defaultFont' => 'DejaVu Sans'])
            ->download($this->namaFile($data, 'pdf'));
    }

    /** Unduh Excel (.xlsx) — satu sheet per bagian laporan. */
    public function excel(Request $request, ReportService $laporan): BinaryFileResponse
    {
        $data = $this->data($request, $laporan);

        return Excel::download(new LaporanExport($data), $this->namaFile($data, 'xlsx'));
    }

    /** Validasi + hitung rentang periode + ambil semua data laporan (dipakai layar, PDF, dan Excel). */
    private function data(Request $request, ReportService $laporan): array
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

        return [
            'periode' => $periode,
            'dari' => $dari,
            'sampai' => $sampai,
            'ringkasan' => $laporan->ringkasan($dari, $sampai),
            'modalPerBahan' => $laporan->modalPerJenisBahan($dari, $sampai),
            'pembayaran' => $laporan->daftarPembayaran($dari, $sampai),
            'belanja' => $laporan->daftarBelanja($dari, $sampai),
        ];
    }

    private function namaFile(array $data, string $ekstensi): string
    {
        return 'laporan-konveksi-'.$data['dari']->format('Ymd').'-'.$data['sampai']->format('Ymd').'.'.$ekstensi;
    }
}