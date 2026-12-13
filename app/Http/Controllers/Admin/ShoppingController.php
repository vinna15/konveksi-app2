<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OrderMaterial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** UC-08: Dashboard Kelola Kebutuhan Bahan Baku (belanja terpusat, urut deadline terdekat). */
class ShoppingController extends Controller
{
    public function index(): View
    {
        $items = $this->antrean()->get()
            ->sortBy(fn (OrderMaterial $m) => $m->order->tanggal_tenggat?->timestamp ?? PHP_INT_MAX)
            ->values();

        $riwayat = OrderMaterial::with('order')->where('status_pengadaan', 'sudah_dibeli')
            ->latest('updated_at')->take(10)->get();

        return view('admin.shopping.index', compact('items', 'riwayat'));
    }

    /** Aksi massal: tandai sudah dibeli + merek aktual toko + harga beli + foto nota. */
    public function markBought(Request $request): RedirectResponse
    {
        $request->validate(['ids' => ['required', 'array', 'min:1'], 'ids.*' => ['integer']], [
            'ids.required' => 'Centang minimal satu item yang sudah dibeli.',
        ]);

        $rules = [];
        foreach ($request->input('ids') as $id) {
            $rules["items.$id.biaya_belanja"] = ['required', 'numeric', 'min:0', 'max:999999999'];
            $rules["items.$id.merek_bahan"] = ['nullable', 'string', 'max:100'];
            $rules["items.$id.foto_nota"] = ['nullable', 'file', 'max:5120', 'extensions:jpg,jpeg,png,pdf'];
        }
        $request->validate($rules, [
            'items.*.biaya_belanja.required' => 'Nominal harga beli wajib diisi untuk item yang dicentang.',
        ]);

        $jumlah = 0;
        foreach ($this->antrean()->whereIn('id', $request->input('ids'))->get() as $bahan) {
            $baris = $request->input("items.{$bahan->id}");
            $nota = $request->file("items.{$bahan->id}.foto_nota");

            $bahan->update([
                'merek_bahan' => filled($baris['merek_bahan'] ?? null) ? $baris['merek_bahan'] : $bahan->merek_bahan,
                'biaya_belanja' => $baris['biaya_belanja'],
                'foto_nota' => $nota?->store("orders/{$bahan->order_id}/nota", 'public') ?? $bahan->foto_nota,
                'status_pengadaan' => 'sudah_dibeli',
            ]);
            $jumlah++;
        }

        return back()->with('success', "{$jumlah} item ditandai sudah dibeli.");
    }

    /** Hanya item belanja_konveksi berstatus perlu_dibeli dari pesanan aktif yang DP-nya sudah lunas. */
    protected function antrean()
    {
        return OrderMaterial::with('order.customer')
            ->where('status_pengadaan', 'perlu_dibeli')
            ->where('sumber_bahan', 'belanja_konveksi')
            ->whereHas('order', fn ($q) => $q->sudahDp()->aktif());
    }
}