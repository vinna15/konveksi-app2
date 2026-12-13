<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\OrderRequest;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** UC-02/03: kelola pesanan & order manual (pelanggan datang langsung). */
class OrderController extends Controller
{
    public function __construct(protected OrderService $service)
    {
    }

    public function index(Request $request): View
    {
        $orders = Order::with('customer')
            ->when($request->filled('q'), function ($q) use ($request) {
                $kata = '%'.$request->input('q').'%';
                $q->where(fn ($w) => $w->where('kode_order', 'like', $kata)
                    ->orWhereHas('customer', fn ($c) => $c->where('nama', 'like', $kata)));
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status_order', $request->input('status')))
            ->when($request->filled('jenis'), fn ($q) => $q->where('jenis_pesanan', $request->input('jenis')))
            ->when($request->filled('pembayaran'), fn ($q) => $q->where('status_pembayaran', $request->input('pembayaran')))
            ->latest()->paginate(12)->withQueryString();

        return view('admin.orders.index', compact('orders'));
    }

    public function create(): View
    {
        return view('admin.orders.create', $this->service->formData() + [
            'order' => null,
            'customers' => User::where('role', User::ROLE_PELANGGAN)->orderBy('nama')->get(['id', 'nama', 'no_hp']),
        ]);
    }

    public function store(OrderRequest $request): RedirectResponse
    {
        $order = $this->service->buatPesanan(
            $request->user(), (int) $request->validated('customer_id'),
            $request->orderAttributes(), $request->sizesData(),
            $request->file('design_file'), $request->validated('link_eksternal'), $request->validated('catatan'),
        );

        return redirect()->route('admin.orders.show', $order)
            ->with('success', "Pesanan manual {$order->kode_order} dibuat.");
    }

    public function show(Order $order): View
    {
        $order->load(['customer', 'sizes', 'designs.uploader', 'appointment', 'materials', 'payments', 'logs.petugas']);

        return view('admin.orders.show', compact('order'));
    }

    public function edit(Order $order): View
    {
        Gate::authorize('update', $order);
        $order->load('sizes');

        return view('admin.orders.edit', $this->service->formData() + ['order' => $order]);
    }

    public function update(OrderRequest $request, Order $order): RedirectResponse
    {
        Gate::authorize('update', $order);

        $this->service->ubahPesanan($order, $request->orderAttributes(), $request->sizesData());

        return redirect()->route('admin.orders.show', $order)->with('success', 'Pesanan diperbarui.');
    }
}