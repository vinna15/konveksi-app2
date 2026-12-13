<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MasterMaterial;
use App\Models\Order;
use App\Models\OrderMaterial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** UC-07: Input Kebutuhan Bahan Baku per pesanan (kain utama + aksesoris pendukung). */
class OrderMaterialController extends Controller
{
    public function index(Order $order): View
    {
        $order->load(['customer', 'materials', 'appointment']);
        $katalog = MasterMaterial::aktif()->orderBy('kategori_bahan')->orderBy('nama_bahan')->get();

        return view('admin.order-materials.index', compact('order', 'katalog'));
    }

    public function store(Request $request, Order $order): RedirectResponse
    {
        $this->pastikanSudahDeal($order);
        $data = $this->validasi($request);

        $order->materials()->create($this->lengkapi($data) + [
            'status_pengadaan' => $data['sumber_bahan'] === 'bawaan_pelanggan' ? 'diterima_dari_pelanggan' : 'perlu_dibeli',
        ]);

        return back()->with('success', 'Kebutuhan bahan ditambahkan.');
    }

    public function update(Request $request, OrderMaterial $material): RedirectResponse
    {
        $data = $this->lengkapi($this->validasi($request));

        // Status pengadaan mengikuti sumber, kecuali bahan sudah dibeli / rusak.
        if (in_array($material->status_pengadaan, ['perlu_dibeli', 'diterima_dari_pelanggan'], true)) {
            $data['status_pengadaan'] = $data['sumber_bahan'] === 'bawaan_pelanggan' ? 'diterima_dari_pelanggan' : 'perlu_dibeli';
        }

        $material->update($data);

        return back()->with('success', 'Kebutuhan bahan diperbarui.');
    }

    public function destroy(OrderMaterial $material): RedirectResponse
    {
        if (! in_array($material->status_pengadaan, ['perlu_dibeli', 'diterima_dari_pelanggan'], true)) {
            throw ValidationException::withMessages(['aksi' => 'Bahan yang sudah dibeli atau dilaporkan rusak tidak dapat dihapus.']);
        }

        $material->delete();

        return back()->with('success', 'Item bahan dihapus.');
    }

    protected function validasi(Request $request): array
    {
        return $request->validate([
            'material_id' => ['nullable', Rule::exists('master_materials', 'id')],
            'nama_bahan' => ['required_without:material_id', 'nullable', 'string', 'max:150'],
            'merek_bahan' => ['nullable', 'string', 'max:100'],
            'kategori_bahan' => ['required', Rule::in(array_keys(config('konveksi.kategori_bahan')))],
            'jumlah_kebutuhan' => ['required', 'string', 'max:50'],
            'sumber_bahan' => ['required', 'in:belanja_konveksi,bawaan_pelanggan'],
        ]);
    }

    /** Bila memilih dari katalog dan nama kosong, isi nama & merek dari katalog. */
    protected function lengkapi(array $data): array
    {
        if (! empty($data['material_id'])) {
            $master = MasterMaterial::find($data['material_id']);
            $data['nama_bahan'] = $data['nama_bahan'] ?: $master?->nama_bahan;
            $data['merek_bahan'] = $data['merek_bahan'] ?: $master?->merek_default;
        }

        return $data;
    }

    protected function pastikanSudahDeal(Order $order): void
    {
        if (! $order->sudahDeal()) {
            throw ValidationException::withMessages(['aksi' => 'Kebutuhan bahan dicatat setelah Deal disimpan.']);
        }
    }
}