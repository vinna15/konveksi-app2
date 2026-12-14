<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderMaterial;
use App\Models\Payment;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $hari = config('konveksi.tenggat_dekat_hari');

        $kpi = [
            'desain' => Order::whereIn('status_order', ['menunggu_desain', 'cek_file', 'revisi', 'layak_teknis'])->count(),
            'deal' => Order::where('status_order', 'acc_desain')->count(),
            'input_bahan' => Order::aktif()->whereNotNull('tanggal_deal')->sudahDp()
                ->whereDoesntHave('materials')->count(),
            'verifikasi' => Payment::where('status_verifikasi', 'menunggu_cek')->count(),
            'belanja' => OrderMaterial::whereIn('status_pengadaan', ['perlu_dibeli', 'dibeli_sebagian'])
                ->where('sumber_bahan', 'belanja_konveksi')
                ->whereHas('order', fn ($q) => $q->sudahDp()->aktif())->count(),
            'sample' => Order::where('status_order', 'pembuatan_sample')->count(),
            'produksi' => Order::where('status_order', 'proses_produksi')->count(),
            'menunggu_qc' => Order::where('status_order', 'proses_produksi')
                ->whereHas('logs', fn ($q) => $q->where('tahapan', 'jahit'))
                ->whereDoesntHave('logs', fn ($q) => $q->where('tahapan', 'qc'))->count(),
            'bahan_rusak' => OrderMaterial::where('jumlah_rusak', '>', 0)
                ->whereHas('order', fn ($q) => $q->aktif())->count(),
            'deadline' => Order::aktif()->whereNotNull('tanggal_tenggat')
                ->whereDate('tanggal_tenggat', '<=', now()->addDays($hari))->count(),
        ];

        $antrean = Order::with('customer')->aktif()->whereNotNull('tanggal_tenggat')
            ->orderBy('tanggal_tenggat')->take(6)->get();

        return view('admin.dashboard', compact('kpi', 'antrean'));
    }
}