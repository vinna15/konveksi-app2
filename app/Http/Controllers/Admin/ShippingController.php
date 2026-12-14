<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\ProductionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** UC-13: ongkir, ekspedisi, resi & bukti serah terima — terkunci sampai Lunas dan tanpa barang perbaikan. */
class ShippingController extends Controller
{
    public function __construct(protected ProductionService $production)
    {
    }

    public function show(Order $order): View
    {
        $order->load(['customer', 'sizes', 'payments', 'logs']);

        return view('admin.shipping.show', compact('order'));
    }

    public function ongkir(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate(['biaya_ongkir' => ['required', 'numeric', 'min:0', 'max:99999999']]);
        $this->production->setOngkir($order, (float) $data['biaya_ongkir']);

        return back()->with('success', 'Ongkos kirim disimpan. Total tagihan diperbarui.');
    }

    public function handover(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'ekspedisi' => ['nullable', 'string', 'max:100'],
            'info_resi_kurir' => ['nullable', 'string', 'max:150'],
            'bukti' => ['required', 'file', 'max:5120', 'extensions:jpg,jpeg,png,pdf'],
        ]);

        $this->production->serahTerima($order, $request->user(), $data['ekspedisi'] ?? null, $data['info_resi_kurir'] ?? null, $request->file('bukti'));

        return redirect()->route('admin.orders.show', $order)->with('success', $order->refresh()->status_order === 'dikirim'
            ? 'Pesanan dikirim. Menunggu konfirmasi penerimaan dari pelanggan.'
            : 'Pesanan selesai diserahterimakan.');
    }
}