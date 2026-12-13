<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** UC-09: verifikasi pembayaran (DP / termin / pelunasan). */
class PaymentController extends Controller
{
    public function __construct(protected OrderService $service)
    {
    }

    public function index(): View
    {
        $menunggu = Payment::with('order.customer')->where('status_verifikasi', 'menunggu_cek')->oldest()->get();
        $riwayat = Payment::with('order.customer')->where('status_verifikasi', '!=', 'menunggu_cek')->latest('tanggal_bayar')->take(15)->get();

        $siapSerah = Order::with('customer')->where('status_order', 'proses_produksi')
            ->whereHas('logs', fn ($q) => $q->where('tahapan', 'qc'))->get();

        return view('admin.payments.index', compact('menunggu', 'riwayat', 'siapSerah'));
    }

    public function verify(Request $request, Payment $payment): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', 'in:valid,ditolak']]);
        $this->service->verifikasiPembayaran($payment, $data['status']);

        return back()->with('success', $data['status'] === 'valid' ? 'Pembayaran dinyatakan valid.' : 'Pembayaran ditolak.');
    }

    /** Admin mencatat pembayaran langsung (mis. tunai) => otomatis valid. */
    public function store(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'jenis_pembayaran' => ['required', 'in:dp,termin_tambahan,pelunasan'],
            'nominal_bayar' => ['required', 'numeric', 'min:1', 'max:9999999999'],
            'metode_bayar' => ['required', 'in:transfer_bank,tunai,qris'],
            'bukti_transfer' => ['nullable', 'file', 'max:5120', 'extensions:jpg,jpeg,png,pdf'],
        ]);

        $this->service->catatPembayaran($order, $data, $request->file('bukti_transfer'), true);

        return back()->with('success', 'Pembayaran dicatat dan dinyatakan valid.');
    }
}