<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderMaterial;
use App\Services\ProductionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** UC-11: dokumentasi bahan rusak & penyesuaian kuantitas produk. */
class DamageController extends Controller
{
    public function __construct(protected ProductionService $production)
    {
    }

    public function index(Order $order): View
    {
        $order->load(['customer', 'materials', 'sizes']);

        return view('admin.damage.index', compact('order'));
    }

    public function store(Request $request, OrderMaterial $material): RedirectResponse
    {
        $data = $request->validate([
            'foto_kerusakan' => ['required', 'file', 'max:5120', 'extensions:jpg,jpeg,png'],
            'jumlah_rusak' => ['required', 'string', 'max:50'],
            'catatan_kerusakan' => ['required', 'string', 'max:2000'],
        ]);

        $this->production->dokumentasiKerusakan($material, $request->file('foto_kerusakan'), $data['jumlah_rusak'], $data['catatan_kerusakan']);

        return back()->with('success', 'Kerusakan bahan didokumentasikan. Pelanggan dapat melihat bukti pada halaman pesanannya.');
    }

    public function adjust(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'jumlah_akhir' => ['required', 'array'],
            'jumlah_akhir.*' => ['required', 'integer', 'min:0'],
        ]);

        $this->production->sesuaikanKuantitas($order, $data['jumlah_akhir']);

        return back()->with('success', 'Kuantitas akhir disesuaikan. Biaya produksi dan sisa pelunasan dihitung ulang.');
    }
}