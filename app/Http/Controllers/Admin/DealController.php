<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** UC-05: Admin mencatat Deal langsung (tanpa appointment) setelah desain di-ACC pelanggan. */
class DealController extends Controller
{
    public function __construct(protected OrderService $service)
    {
    }

    public function index(): View
    {
        $siapDeal = Order::with('customer')->where('status_order', 'acc_desain')->latest()->get();
        $sudahDeal = Order::with('customer')->whereNotNull('tanggal_deal')->aktif()->orderByDesc('tanggal_deal')->take(15)->get();

        return view('admin.deals.index', compact('siapDeal', 'sudahDeal'));
    }

    public function show(Order $order): View
    {
        $order->load(['customer', 'sizes', 'designs']);

        return view('admin.deals.form', compact('order'));
    }

    public function store(Request $request, Order $order): RedirectResponse
    {
        $request->merge(['butuh_sample' => $request->boolean('butuh_sample')]);

        $rules = [
            'harga' => ['required', 'array'],
            'butuh_sample' => ['boolean'],
            'biaya_sample_awal' => [Rule::requiredIf($request->boolean('butuh_sample')), 'nullable', 'numeric', 'min:0', 'max:99999999'],
            'metode_pengiriman' => ['required', 'in:ambil_sendiri,diantar_kurir'],
            'alamat_pengiriman' => ['required_if:metode_pengiriman,diantar_kurir', 'nullable', 'string', 'max:1000'],
            'tanggal_tenggat' => ['required', 'date', 'after_or_equal:today'],
            'catatan_deal' => ['nullable', 'string', 'max:2000'],
        ];
        foreach ($order->sizes as $size) {
            $rules["harga.{$size->id}"] = ['required', 'numeric', 'min:1', 'max:99999999'];
        }

        $data = $request->validate($rules, [
            'harga.*.required' => 'Harga satuan setiap ukuran wajib diisi.',
            'harga.*.min' => 'Harga satuan harus lebih dari 0.',
            'alamat_pengiriman.required_if' => 'Alamat wajib diisi untuk pengiriman kurir.',
        ]);

        $this->service->simpanDeal($order, $data);

        return redirect()->route('admin.orders.show', $order)
            ->with('success', 'Deal dicatat. Spesifikasi pesanan kini terkunci dan tagihan DP terbit.');
    }
}