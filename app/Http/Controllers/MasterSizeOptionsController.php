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
            'jenis_produk' => ['required', 'string', 'max:100'],
            'standar_ukuran' => ['required', 'in:indo,luar_negeri'],
        ]);

        $ukuran = MasterSize::aktif()
            ->where('jenis_produk', $data['jenis_produk'])
            ->where('standar_ukuran', MasterSize::STANDAR_MAP[$data['standar_ukuran']])
            ->orderBy('lingkar_dada')
            ->get(['nama_ukuran', 'lingkar_dada', 'panjang_baju', 'panjang_lengan']);

        return response()->json($ukuran);
    }
}