<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MasterMaterial;
use App\Models\Order;
use App\Models\OrderMaterial;
use App\Services\MaterialService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** UC-07: Input Kebutuhan Bahan Baku per pesanan — hanya setelah Deal dan DP terpenuhi (BR-13). */
class OrderMaterialController extends Controller
{
    public function __construct(protected MaterialService $materials)
    {
    }

    public function index(Order $order): View
    {
        $order->load(['customer', 'materials', 'preferensiMaterial']);
        $katalog = MasterMaterial::aktif()->orderBy('kategori_bahan')->orderBy('nama_bahan')->get();

        return view('admin.order-materials.index', compact('order', 'katalog'));
    }

    public function store(Request $request, Order $order): RedirectResponse
    {
        $this->materials->tambah($order, $this->validasi($request));

        return back()->with('success', 'Kebutuhan bahan ditambahkan.');
    }

    public function update(Request $request, OrderMaterial $material): RedirectResponse
    {
        $this->materials->ubah($material, $this->validasi($request));

        return back()->with('success', 'Kebutuhan bahan diperbarui.');
    }

    public function destroy(OrderMaterial $material): RedirectResponse
    {
        $this->materials->hapus($material);

        return back()->with('success', 'Item bahan dihapus.');
    }

    protected function validasi(Request $request): array
    {
        $data = $request->validate([
            'material_id' => ['nullable', Rule::exists('master_materials', 'id')],
            'nama_bahan' => ['required_without:material_id', 'nullable', 'string', 'max:150'],
            'merek_bahan' => ['nullable', 'string', 'max:100'],
            'kategori_bahan' => ['required', Rule::in(array_keys(config('konveksi.kategori_bahan')))],
            'jumlah_kebutuhan' => ['required', 'numeric', 'gt:0', 'max:99999999'],
            'satuan' => ['required_without:material_id', 'nullable', 'string', 'max:20'],
            'sumber_bahan' => ['required', 'in:belanja_konveksi,bawaan_pelanggan'],
        ]);
        $data['jumlah_kebutuhan'] = (float) $data['jumlah_kebutuhan'];
        $data['nama_bahan'] = $data['nama_bahan'] ?? null;
        $data['satuan'] = $data['satuan'] ?? null;

        return $data;
    }
}