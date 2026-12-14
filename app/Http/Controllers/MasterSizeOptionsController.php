<?php

namespace App\Http\Controllers;

use App\Models\MasterSize;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Endpoint JSON untuk formulir pesanan: daftar ukuran standar + dimensi cm dari MASTER_SIZES. */
class MasterSizeOptionsController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'kategori_produk' => ['required', 'in:atasan,bawahan,terusan'],
            'jenis_produk' => ['required', 'string', 'max:100'],
            'standar_ukuran' => ['required', 'in:indo,luar_negeri'],
        ]);

        $ukuran = MasterSize::aktif()
            ->where('kategori_produk', $data['kategori_produk'])
            ->where('jenis_produk', $data['jenis_produk'])
            ->where('standar_ukuran', MasterSize::STANDAR_MAP[$data['standar_ukuran']])
            ->orderBy('id')
            ->get(array_merge(['nama_ukuran'], MasterSize::KOLOM_DIMENSI));

        return response()->json($ukuran);
    }
}