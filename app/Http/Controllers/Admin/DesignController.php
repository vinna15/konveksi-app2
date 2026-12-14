<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderDesign;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** UC-04: Halaman Kerja Desain — mockup (PO Penuh) atau cek file (Makloon). */
class DesignController extends Controller
{
    public function __construct(protected OrderService $service)
    {
    }

    public function index(Order $order): View
    {
        $order->load(['customer', 'designs.uploader']);

        return view('admin.designs.index', compact('order'));
    }

    public function storeMockup(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'design_file' => ['nullable', 'file', 'max:10240', 'extensions:jpg,jpeg,png,pdf'],
            'link_eksternal' => ['nullable', 'url', 'max:255'],
        ]);

        $desain = $this->service->unggahMockup($order, $request->user(), $request->file('design_file'), $data['link_eksternal'] ?? null);

        return back()->with('success', "Mockup {$desain->namaVersi()} diunggah dan menunggu review pelanggan.");
    }

    /** Makloon: Admin meminta perbaikan file (file pecah / belum siap cetak). */
    public function revision(Request $request, OrderDesign $design): RedirectResponse
    {
        abort_unless($design->tipe_file === 'file_produksi_makloon', 403);

        $data = $request->validate(['catatan_revisi' => ['required', 'string', 'max:2000']]);
        $this->service->mintaRevisi($design, $data['catatan_revisi']);

        return back()->with('success', 'Permintaan perbaikan file dikirim ke pelanggan.');
    }

    /** Makloon: "Tandai Layak Teknis" (bukan ACC final; pelanggan yang memutuskan ACC). */
    public function acc(OrderDesign $design): RedirectResponse
    {
        abort_unless($design->tipe_file === 'file_produksi_makloon', 403);

        $this->service->tandaiLayakTeknis($design);

        return back()->with('success', 'File dinyatakan layak teknis. Menunggu ACC final dari pelanggan.');
    }
}