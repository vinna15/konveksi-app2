<?php

namespace Database\Seeders;

use App\Models\MasterSize;
use Illuminate\Database\Seeder;

/**
 * Standar ukuran awal (cm). Angka adalah nilai contoh yang dapat diubah Admin
 * pada menu Standar Ukuran sesuai pola konveksi masing-masing.
 */
class MasterSizeSeeder extends Seeder
{
    public function run(): void
    {
        // [nama, lingkar dada, panjang baju, panjang lengan]
        $indonesia = [
            ['S', 100, 68, 22], ['M', 104, 70, 23], ['L', 108, 72, 24],
            ['XL', 112, 74, 25], ['XXL', 116, 76, 26], ['XXXL', 120, 78, 27],
        ];
        $usEu = [
            ['S', 96, 66, 21], ['M', 102, 69, 22], ['L', 108, 72, 23],
            ['XL', 114, 75, 24], ['XXL', 120, 78, 25],
        ];

        foreach (['Kaos Polos', 'Kemeja PDH'] as $model) {
            foreach ($indonesia as [$n, $ld, $pb, $pl]) {
                $this->simpan($model, 'indonesia', $n, $ld, $pb, $model === 'Kemeja PDH' ? $pl + 36 : $pl);
            }
            foreach ($usEu as [$n, $ld, $pb, $pl]) {
                $this->simpan($model, 'us_eu', $n, $ld, $pb, $model === 'Kemeja PDH' ? $pl + 36 : $pl);
            }
        }
    }

    protected function simpan(string $model, string $standar, string $nama, float $ld, float $pb, float $pl): void
    {
        MasterSize::updateOrCreate(
            ['jenis_produk' => $model, 'standar_ukuran' => $standar, 'nama_ukuran' => $nama],
            ['lingkar_dada' => $ld, 'panjang_baju' => $pb, 'panjang_lengan' => $pl, 'status_aktif' => true]
        );
    }
}