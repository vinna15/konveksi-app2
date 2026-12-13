<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\ReportService;
use Illuminate\View\View;

/** Dashboard Eksekutif: KPI omzet & modal bulan ini, tren 6 bulan, rasio kualitas QC. */
class DashboardController extends Controller
{
    public function __invoke(ReportService $laporan): View
    {
        $dari = now()->startOfMonth();
        $sampai = now()->endOfMonth();

        $ringkasan = $laporan->ringkasan($dari, $sampai);
        $deret = $laporan->deretBulanan(6);
        $qc = $ringkasan['qc'];

        $chartTren = [
            'type' => 'bar',
            'data' => [
                'labels' => $deret['label'],
                'datasets' => [
                    ['label' => 'Omzet', 'data' => $deret['omzet'], 'backgroundColor' => '#1A435A', 'borderRadius' => 6],
                    ['label' => 'Modal Bahan', 'data' => $deret['modal'], 'backgroundColor' => '#4987A4', 'borderRadius' => 6],
                ],
            ],
            'options' => [
                'responsive' => true,
                'maintainAspectRatio' => false,
                'plugins' => ['legend' => ['position' => 'bottom']],
                'scales' => ['y' => ['beginAtZero' => true]],
            ],
        ];

        $chartQc = [
            'type' => 'doughnut',
            'data' => [
                'labels' => ['Lolos', 'Perbaikan', 'Reject'],
                'datasets' => [[
                    'data' => [$qc['lolos'], $qc['perbaikan'], $qc['reject']],
                    'backgroundColor' => ['#166534', '#92400E', '#991B1B'],
                ]],
            ],
            'options' => [
                'responsive' => true,
                'maintainAspectRatio' => false,
                'cutout' => '65%',
                'plugins' => ['legend' => ['position' => 'bottom']],
            ],
        ];

        $kpi = [
            'aktif' => Order::aktif()->count(),
            'deadline' => Order::aktif()->whereNotNull('tanggal_tenggat')
                ->whereDate('tanggal_tenggat', '<=', now()->addDays(config('konveksi.tenggat_dekat_hari')))->count(),
            'belum_lunas' => Order::aktif()->where('status_pembayaran', '!=', 'lunas')->whereNotNull('tanggal_tenggat')->count(),
        ];

        return view('owner.dashboard', compact('ringkasan', 'chartTren', 'chartQc', 'kpi'));
    }
}