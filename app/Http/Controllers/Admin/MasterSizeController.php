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
            ->when($request->filled('jenis_produk'), fn ($q) => $q->where('jenis_produk', $request->input('jenis_produk')))
            ->when($request->filled('standar'), fn ($q) => $q->where('standar_ukuran', $request->input('standar')))
            ->orderBy('jenis_produk')->orderBy('standar_ukuran')->orderBy('lingkar_dada')
            ->paginate(20)->withQueryString();

        $produk = MasterSize::distinct()->orderBy('jenis_produk')->pluck('jenis_produk');

        return view('admin.sizes.index', compact('sizes', 'produk'));
    }

    public function create(): View
    {
        return view('admin.sizes.form', ['size' => new MasterSize(['status_aktif' => true, 'standar_ukuran' => 'indonesia'])]);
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

    public function toggle(MasterSize $size): RedirectResponse
    {
        $size->update(['status_aktif' => ! $size->status_aktif]);

        return back()->with('success', $size->status_aktif ? 'Ukuran diaktifkan.' : 'Ukuran dinonaktifkan.');
    }

    protected function validasi(Request $request, ?MasterSize $size = null): array
    {
        $data = $request->validate([
            'jenis_produk' => ['required', 'string', 'max:100'],
            'standar_ukuran' => ['required', Rule::in(['indonesia', 'us_eu'])],
            'nama_ukuran' => ['required', 'string', 'max:20', Rule::unique('master_sizes')
                ->where('jenis_produk', $request->input('jenis_produk'))
                ->where('standar_ukuran', $request->input('standar_ukuran'))
                ->ignore($size?->id)],
            'lingkar_dada' => ['required', 'numeric', 'min:1', 'max:999.99'],
            'panjang_baju' => ['required', 'numeric', 'min:1', 'max:999.99'],
            'panjang_lengan' => ['nullable', 'numeric', 'min:0', 'max:999.99'],
        ], [
            'nama_ukuran.unique' => 'Label ukuran ini sudah ada untuk model pakaian dan standar yang sama.',
        ]);
        $data['status_aktif'] = $request->boolean('status_aktif');

        return $data;
    }
}