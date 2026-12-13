<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\ProductionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** UC-10 & UC-12: pembuatan sample dan pembaruan tahapan produksi. */
class ProductionController extends Controller
{
    public function __construct(protected ProductionService $production)
    {
    }

    public function index(): View
    {
        $orders = Order::with(['customer', 'logs'])
            ->whereIn('status_order', ['pembuatan_sample', 'proses_produksi'])
            ->orderBy('tanggal_tenggat')->get();

        return view('admin.production.index', compact('orders'));
    }

    public function show(Order $order): View
    {
        $order->load(['customer', 'sizes', 'logs.petugas']);

        return view('admin.production.show', compact('order'));
    }

    public function sample(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'foto_progres' => ['required', 'file', 'max:5120', 'extensions:jpg,jpeg,png'],
            'keterangan' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->production->unggahSample($order, $request->user(), $request->file('foto_progres'), $data['keterangan'] ?? null);

        return back()->with('success', 'Hasil sample diunggah. Menunggu keputusan pelanggan (batas konfirmasi '
            .config('konveksi.batas_konfirmasi_sample_jam').' jam).');
    }

    public function sampleCharge(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate(['nominal' => ['required', 'numeric', 'min:1', 'max:99999999']]);
        $this->production->catatBiayaTambahanSample($order, (float) $data['nominal']);

        return back()->with('success', 'Biaya tambahan sample dicatat dan menambah total tagihan.');
    }

    public function stage(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'tahapan' => ['required', 'in:potong,sablon_bordir,jahit'],
            'foto_progres' => ['nullable', 'file', 'max:5120', 'extensions:jpg,jpeg,png'],
            'keterangan' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->production->catatTahapan($order, $request->user(), $data['tahapan'], $request->file('foto_progres'), $data['keterangan'] ?? null);

        return back()->with('success', 'Progres produksi diperbarui.');
    }
}