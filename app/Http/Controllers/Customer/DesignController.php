<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderDesign;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Halaman Review & ACC Desain (pelanggan). */
class DesignController extends Controller
{
    public function __construct(protected OrderService $service)
    {
    }

    public function index(Order $order): View
    {
        Gate::authorize('view', $order);
        $order->load(['designs.uploader']);

        return view('customer.designs.index', compact('order'));
    }

    /** Makloon: unggah perbaikan file produksi (V2, V3, ...). */
    public function store(Request $request, Order $order): RedirectResponse
    {
        Gate::authorize('act', $order);

        $data = $request->validate([
            'design_file' => ['nullable', 'file', 'max:10240', 'extensions:jpg,jpeg,png,pdf,cdr,ai'],
            'link_eksternal' => ['nullable', 'url', 'max:255'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->service->unggahFileMakloon($order, $request->user(), $request->file('design_file'), $data['link_eksternal'] ?? null, $data['catatan'] ?? null);

        return back()->with('success', 'Versi baru file desain terkirim dan menunggu pengecekan Admin.');
    }

    /** ACC final pelanggan: mockup PO, atau file Makloon yang sudah layak teknis (AC33). */
    public function acc(OrderDesign $design): RedirectResponse
    {
        Gate::authorize('act', $design->order);
        abort_unless(in_array($design->tipe_file, ['mockup_po', 'file_produksi_makloon'], true), 403);

        $this->service->accDesain($design);

        return back()->with('success', 'Desain di-ACC dan dikunci. Admin akan mencatat Deal bersama Anda.');
    }

    public function revision(Request $request, OrderDesign $design): RedirectResponse
    {
        Gate::authorize('act', $design->order);
        abort_unless($design->tipe_file === 'mockup_po', 403);

        $data = $request->validate(['catatan_revisi' => ['required', 'string', 'max:2000']]);
        $this->service->mintaRevisi($design, $data['catatan_revisi']);

        return back()->with('success', 'Catatan revisi terkirim ke desainer.');
    }
}