<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MasterSize;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** UC-16: Kelola Standar Ukuran (model pakaian, standar Indonesia/US-EU, label, dimensi cm). */
class MasterSizeController extends Controller
{
    public function index(Request $request): View
    {
        $sizes = MasterSize::query()
            ->when($request->filled('kategori'), fn ($q) => $q->where('kategori_produk', $request->input('kategori')))
            ->when($request->filled('jenis_produk'), fn ($q) => $q->where('jenis_produk', $request->input('jenis_produk')))
            ->when($request->filled('standar'), fn ($q) => $q->where('standar_ukuran', $request->input('standar')))
            ->orderBy('kategori_produk')->orderBy('jenis_produk')->orderBy('standar_ukuran')->orderBy('id')
            ->paginate(20)->withQueryString();

        $produk = MasterSize::distinct()->orderBy('jenis_produk')->pluck('jenis_produk');

        return view('admin.sizes.index', compact('sizes', 'produk'));
    }

    public function create(): View
    {
        return view('admin.sizes.form', ['size' => new MasterSize(['status_aktif' => true, 'standar_ukuran' => 'indonesia', 'kategori_produk' => 'atasan'])]);
    }

    public function store(Request $request): RedirectResponse
    {
        MasterSize::create($this->validasi($request));

        return redirect()->route('admin.sizes.index')->with('success', 'Standar ukuran ditambahkan.');
    }

    public function edit(MasterSize $size): View
    {
        return view('admin.sizes.form', compact('size'));
    }

    public function update(Request $request, MasterSize $size): RedirectResponse
    {
        $size->update($this->validasi($request, $size));

        return redirect()->route('admin.sizes.index')->with('success', 'Standar ukuran diperbarui.');
    }

    /** BR-24 / AC40: hapus dengan konfirmasi di UI; ditolak bila sudah dipakai pesanan. */
    public function destroy(MasterSize $size): RedirectResponse
    {
        if ($size->dipakai()) {
            return back()->withErrors(['aksi' => "Ukuran {$size->nama_ukuran} ({$size->jenis_produk}) sudah dipakai pada pesanan sehingga tidak dapat dihapus. Nonaktifkan saja."]);
        }

        $size->delete();

        return redirect()->route('admin.sizes.index')->with('success', 'Standar ukuran dihapus.');
    }

    public function toggle(MasterSize $size): RedirectResponse
    {
        $size->update(['status_aktif' => ! $size->status_aktif]);

        return back()->with('success', $size->status_aktif ? 'Ukuran diaktifkan.' : 'Ukuran dinonaktifkan.');
    }

    protected function validasi(Request $request, ?MasterSize $size = null): array
    {
        $kategori = $request->input('kategori_produk');
        $dimensi = config('konveksi.dimensi')[$kategori] ?? [];

        $rules = [
            'kategori_produk' => ['required', Rule::in(array_keys(config('konveksi.kategori_produk')))],
            'jenis_produk' => ['required', 'string', 'max:100'],
            'standar_ukuran' => ['required', Rule::in(['indonesia', 'us_eu'])],
            'nama_ukuran' => ['required', 'string', 'max:20', Rule::unique('master_sizes')
                ->where('kategori_produk', $kategori)
                ->where('jenis_produk', $request->input('jenis_produk'))
                ->where('standar_ukuran', $request->input('standar_ukuran'))
                ->ignore($size?->id)],
        ];
        foreach (MasterSize::KOLOM_DIMENSI as $kolom) {
            $meta = $dimensi[$kolom] ?? null;
            $rules[$kolom] = [$meta && $meta['wajib'] ? 'required' : 'nullable', 'numeric', 'min:0', 'max:999.99'];
        }

        $data = $request->validate($rules, [
            'nama_ukuran.unique' => 'Label ukuran ini sudah ada untuk model pakaian dan standar yang sama.',
        ]);
        $data['status_aktif'] = $request->boolean('status_aktif');
        // Kolom dimensi di luar kategori dikosongkan agar data bersih.
        foreach (MasterSize::KOLOM_DIMENSI as $kolom) {
            if (! isset($dimensi[$kolom])) {
                $data[$kolom] = null;
            }
        }

        return $data;
    }
}