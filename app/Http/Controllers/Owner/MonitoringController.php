<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Monitoring pesanan & kinerja QC (read-only untuk Owner). */
class MonitoringController extends Controller
{
    public function index(Request $request, ReportService $laporan): View
    {
        $orders = Order::with(['customer', 'logs'])
            ->when($request->filled('q'), function ($q) use ($request) {
                $kata = '%'.$request->input('q').'%';
                $q->where(fn ($w) => $w->where('kode_order', 'like', $kata)
                    ->orWhereHas('customer', fn ($c) => $c->where('nama', 'like', $kata)));
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status_order', $request->input('status')))
            ->when($request->filled('jenis'), fn ($q) => $q->where('jenis_pesanan', $request->input('jenis')))
            ->orderByRaw('tanggal_tenggat IS NULL, tanggal_tenggat ASC')
            ->paginate(12)->withQueryString();

        $qc = $laporan->kualitasQc(now()->startOfYear(), now()->endOfYear());

        return view('owner.monitoring.index', compact('orders', 'qc'));
    }

    public function show(Order $order): View
    {
        $order->load(['customer', 'sizes', 'designs.uploader', 'appointment', 'materials', 'payments', 'logs.petugas']);

        return view('owner.monitoring.show', compact('order'));
    }
}