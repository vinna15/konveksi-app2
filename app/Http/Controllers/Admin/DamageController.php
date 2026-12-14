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
            'jumlah_rusak' => ['required', 'numeric', 'gt:0', 'max:99999999'],
            'catatan_kerusakan' => ['required', 'string', 'max:2000'],
        ]);

        $this->production->dokumentasiKerusakan($material, $request->file('foto_kerusakan'), (float) $data['jumlah_rusak'], $data['catatan_kerusakan']);

        return back()->with('success', 'Kerusakan didokumentasikan. Lanjutkan dengan penyesuaian kuantitas; pelanggan baru diberi tahu setelah itu.');
    }

    public function adjust(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'jumlah_akhir' => ['required', 'array'],
            'jumlah_akhir.*' => ['required', 'integer', 'min:0'],
        ]);

        $this->production->sesuaikanKuantitas($order, $data['jumlah_akhir']);

        return back()->with('success', 'Kuantitas akhir disesuaikan, tagihan dihitung ulang, dan pelanggan kini dapat melihat informasi kerusakan.');
    }
}