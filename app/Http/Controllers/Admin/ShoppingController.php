<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OrderMaterial;
use App\Services\MaterialService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * UC-08: Dashboard Kelola Kebutuhan Bahan Baku.
 * Kebutuhan sejenis dari banyak pesanan digabung (nama + merek + kategori + satuan), diurutkan menurut
 * tenggat terdekat, dan dapat dibelanjakan bertahap (sisa = kebutuhan - dibeli).
 */
class ShoppingController extends Controller
{
    public function __construct(protected MaterialService $materials)
    {
    }

    public function index(): View
    {
        $items = $this->antrean()->get();

        $grup = $items->groupBy(fn (OrderMaterial $m) => mb_strtolower(implode('|', [
            $m->nama_bahan, $m->merek_bahan, $m->kategori_bahan, $m->satuan,
        ])))->map(function ($baris) {
            $baris = $baris->sortBy(fn (OrderMaterial $m) => $m->order->tanggal_tenggat?->timestamp ?? PHP_INT_MAX)->values();
            $pertama = $baris->first();

            return (object) [
                'nama_bahan' => $pertama->nama_bahan,
                'merek_bahan' => $pertama->merek_bahan,
                'kategori' => $pertama->kategoriLabel(),
                'satuan' => $pertama->satuan,
                'total_kebutuhan' => $baris->sum('jumlah_kebutuhan'),
                'total_sisa' => $baris->sum(fn (OrderMaterial $m) => $m->sisaBeli()),
                'tenggat' => $baris->map(fn ($m) => $m->order->tanggal_tenggat)->filter()->min(),
                'baris' => $baris,
            ];
        })->sortBy(fn ($g) => $g->tenggat?->timestamp ?? PHP_INT_MAX)->values();

        $riwayat = OrderMaterial::with('order')->where('jumlah_dibeli', '>', 0)
            ->latest('updated_at')->take(10)->get();

        return view('admin.shopping.index', compact('grup', 'riwayat'));
    }

    /** Catat pembelian bertahap per item: jumlah dibeli, merek aktual, harga beli, foto nota. */
    public function markBought(Request $request): RedirectResponse
    {
        $request->validate(['ids' => ['required', 'array', 'min:1'], 'ids.*' => ['integer']], [
            'ids.required' => 'Centang minimal satu item yang dibeli.',
        ]);

        $rules = [];
        foreach ($request->input('ids') as $id) {
            $rules["items.$id.jumlah_dibeli"] = ['required', 'numeric', 'gt:0', 'max:99999999'];
            $rules["items.$id.biaya_belanja"] = ['required', 'numeric', 'min:0', 'max:999999999'];
            $rules["items.$id.merek_bahan"] = ['nullable', 'string', 'max:100'];
            $rules["items.$id.foto_nota"] = ['nullable', 'file', 'max:5120', 'extensions:jpg,jpeg,png,pdf'];
        }
        $request->validate($rules, [
            'items.*.jumlah_dibeli.required' => 'Jumlah yang dibeli wajib diisi untuk item yang dicentang.',
            'items.*.biaya_belanja.required' => 'Nominal harga beli wajib diisi untuk item yang dicentang.',
        ]);

        $jumlah = 0;
        foreach ($this->antrean()->whereIn('id', $request->input('ids'))->get() as $bahan) {
            $baris = $request->input("items.{$bahan->id}");

            $this->materials->catatBelanja(
                $bahan,
                (float) $baris['jumlah_dibeli'],
                (float) $baris['biaya_belanja'],
                $baris['merek_bahan'] ?? null,
                $request->file("items.{$bahan->id}.foto_nota"),
            );
            $jumlah++;
        }

        return back()->with('success', "{$jumlah} pembelian dicatat.");
    }

    /** Hanya item belanja_konveksi yang masih punya sisa dari pesanan aktif dengan DP terpenuhi. */
    protected function antrean()
    {
        return OrderMaterial::with('order.customer')
            ->whereIn('status_pengadaan', ['perlu_dibeli', 'dibeli_sebagian'])
            ->where('sumber_bahan', 'belanja_konveksi')
            ->whereHas('order', fn ($q) => $q->sudahDp()->aktif());
    }
}