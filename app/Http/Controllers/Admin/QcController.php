<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\ProductionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Halaman Input Quality Control: lolos + perbaikan + reject harus sama dengan total kuantitas akhir. */
class QcController extends Controller
{
    public function __construct(protected ProductionService $production)
    {
    }

    public function show(Order $order): View
    {
        $order->load(['customer', 'sizes', 'logs.petugas']);

        return view('admin.qc.show', compact('order'));
    }

    public function store(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'jumlah_lolos' => ['required', 'integer', 'min:0'],
            'jumlah_perbaikan' => ['required', 'integer', 'min:0'],
            'jumlah_reject' => ['required', 'integer', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:2000'],
            'foto_progres' => ['nullable', 'file', 'max:5120', 'extensions:jpg,jpeg,png'],
        ]);

        $this->production->catatQc(
            $order, $request->user(),
            (int) $data['jumlah_lolos'], (int) $data['jumlah_perbaikan'], (int) $data['jumlah_reject'],
            $data['keterangan'] ?? null, $request->file('foto_progres'),
        );

        return redirect()->route('admin.shipping.show', $order)
            ->with('success', 'Hasil QC tersimpan. Input ongkir (jika dikirim) dan tagih pelunasan.');
    }
}