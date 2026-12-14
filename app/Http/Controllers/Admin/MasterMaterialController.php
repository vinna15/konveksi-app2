<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MasterMaterial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** UC-15: Kelola Master Katalog Bahan (tambah, ubah, hapus dengan konfirmasi, nonaktifkan). */
class MasterMaterialController extends Controller
{
    public function index(Request $request): View
    {
        $materials = MasterMaterial::query()
            ->when($request->filled('q'), fn ($q) => $q->where('nama_bahan', 'like', '%'.$request->input('q').'%'))
            ->when($request->filled('kategori'), fn ($q) => $q->where('kategori_bahan', $request->input('kategori')))
            ->orderByDesc('status_aktif')->orderBy('nama_bahan')
            ->paginate(15)->withQueryString();

        return view('admin.materials.index', compact('materials'));
    }

    public function create(): View
    {
        return view('admin.materials.form', ['material' => new MasterMaterial(['status_aktif' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        MasterMaterial::create($this->validasi($request));

        return redirect()->route('admin.materials.index')->with('success', 'Bahan ditambahkan ke katalog.');
    }

    public function edit(MasterMaterial $material): View
    {
        return view('admin.materials.form', compact('material'));
    }

    public function update(Request $request, MasterMaterial $material): RedirectResponse
    {
        $material->update($this->validasi($request));

        return redirect()->route('admin.materials.index')->with('success', 'Katalog bahan diperbarui.');
    }

    /** BR-24 / AC40: hapus dengan konfirmasi di UI; ditolak bila sudah dipakai pesanan. */
    public function destroy(MasterMaterial $material): RedirectResponse
    {
        if ($material->dipakai()) {
            return back()->withErrors(['aksi' => "Bahan {$material->nama_bahan} sudah dipakai pada pesanan sehingga tidak dapat dihapus. Nonaktifkan saja."]);
        }

        $material->delete();

        return redirect()->route('admin.materials.index')->with('success', 'Bahan dihapus dari katalog.');
    }

    public function toggle(MasterMaterial $material): RedirectResponse
    {
        $material->update(['status_aktif' => ! $material->status_aktif]);

        return back()->with('success', $material->status_aktif ? 'Bahan diaktifkan.' : 'Bahan dinonaktifkan.');
    }

    protected function validasi(Request $request): array
    {
        $data = $request->validate([
            'nama_bahan' => ['required', 'string', 'max:100'],
            'merek_default' => ['nullable', 'string', 'max:100'],
            'kategori_bahan' => ['required', Rule::in(array_keys(config('konveksi.kategori_bahan')))],
            'satuan_ukur' => ['required', 'string', 'max:30'],
        ]);
        $data['status_aktif'] = $request->boolean('status_aktif');

        return $data;
    }
}