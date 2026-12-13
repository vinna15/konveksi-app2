<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Halaman Konfirmasi Pembayaran (pelanggan): unggah bukti DP / termin / pelunasan. */
class PaymentController extends Controller
{
    public function __construct(protected OrderService $service)
    {
    }

    public function index(Order $order): View
    {
        Gate::authorize('view', $order);
        $order->load(['sizes', 'payments', 'appointment', 'logs']);

        return view('customer.payments.index', compact('order'));
    }

    public function store(Request $request, Order $order): RedirectResponse
    {
        Gate::authorize('act', $order);

        $data = $request->validate([
            'jenis_pembayaran' => ['required', 'in:dp,termin_tambahan,pelunasan'],
            'nominal_bayar' => ['required', 'numeric', 'min:1', 'max:9999999999'],
            'metode_bayar' => ['required', 'in:transfer_bank,qris'],
            'bukti_transfer' => ['required', 'file', 'max:5120', 'extensions:jpg,jpeg,png,pdf'],
        ]);

        $this->service->catatPembayaran($order, $data, $request->file('bukti_transfer'), false);

        return back()->with('success', 'Bukti pembayaran terkirim. Menunggu verifikasi Admin.');
    }
}