<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\ProductionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Halaman Review & ACC Sample (pelanggan): maksimal 2x revisi gratis. */
class SampleController extends Controller
{
    public function __construct(protected ProductionService $production)
    {
    }

    public function show(Order $order): View
    {
        Gate::authorize('view', $order);
        abort_unless($order->butuh_sample, 404);

        $order->load('logs.petugas');

        return view('customer.samples.review', compact('order'));
    }

    public function acc(Request $request, Order $order): RedirectResponse
    {
        Gate::authorize('act', $order);

        $this->production->accSample($order, $request->user());

        return redirect()->route('customer.orders.show', $order)
            ->with('success', 'Sample di-ACC. Produksi massal dibuka.');
    }

    public function revision(Request $request, Order $order): RedirectResponse
    {
        Gate::authorize('act', $order);

        $data = $request->validate(['catatan' => ['required', 'string', 'max:2000']]);
        $log = $this->production->mintaRevisiSample($order, $request->user(), $data['catatan']);

        $pesan = $order->fresh()->jumlahRevisiBerbayar() > 0
            ? 'Catatan revisi terkirim. Revisi ini di luar kuota gratis, Admin akan mencatat biaya tambahan.'
            : 'Catatan revisi terkirim (revisi gratis).';

        return redirect()->route('customer.orders.show', $order)->with('success', $pesan);
    }
}