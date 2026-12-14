<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\OrderRequest;
use App\Models\Order;
use App\Services\OrderService;
use App\Services\ProductionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(protected OrderService $service, protected ProductionService $production)
    {
    }

    public function index(Request $request): View
    {
        $orders = Order::where('customer_id', $request->user()->id)
            ->when($request->filled('status'), fn ($q) => $q->where('status_order', $request->input('status')))
            ->when($request->filled('q'), fn ($q) => $q->where('kode_order', 'like', '%'.$request->input('q').'%'))
            ->latest()->paginate(10)->withQueryString();

        return view('customer.orders.index', compact('orders'));
    }

    public function create(): View
    {
        return view('customer.orders.create', $this->service->formData() + ['order' => null]);
    }

    public function store(OrderRequest $request): RedirectResponse
    {
        $order = $this->service->buatPesanan(
            $request->user(), $request->user()->id,
            $request->orderAttributes(), $request->sizesData(),
            $request->file('design_file'), $request->validated('link_eksternal'), $request->validated('catatan'),
        );

        return redirect()->route('customer.orders.show', $order)
            ->with('success', "Pesanan {$order->kode_order} berhasil dibuat.");
    }

    public function show(Order $order): View
    {
        Gate::authorize('view', $order);

        $order->load(['sizes', 'designs.uploader', 'materials', 'payments', 'logs.petugas']);

        return view('customer.orders.show', compact('order'));
    }

    public function edit(Order $order): View
    {
        Gate::authorize('update', $order);

        $order->load('sizes');

        return view('customer.orders.edit', $this->service->formData() + ['order' => $order]);
    }

    public function update(OrderRequest $request, Order $order): RedirectResponse
    {
        Gate::authorize('update', $order);

        $this->service->ubahPesanan($order, $request->orderAttributes(), $request->sizesData());

        return redirect()->route('customer.orders.show', $order)->with('success', 'Pesanan berhasil diperbarui.');
    }

    /** Pesanan kurir: pelanggan mengonfirmasi barang sudah diterima => selesai (PRD BR-22). */
    public function receive(Order $order): RedirectResponse
    {
        Gate::authorize('act', $order);

        $this->production->konfirmasiPenerimaan($order);

        return redirect()->route('customer.orders.show', $order)->with('success', 'Terima kasih, penerimaan pesanan dikonfirmasi. Pesanan selesai.');
    }
}