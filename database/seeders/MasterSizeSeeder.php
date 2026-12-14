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
        // Atasan: [nama, lingkar dada, panjang baju, panjang lengan]
        $indonesia = [
            ['S', 100, 68, 22], ['M', 104, 70, 23], ['L', 108, 72, 24],
            ['XL', 112, 74, 25], ['XXL', 116, 76, 26], ['XXXL', 120, 78, 27],
        ];
        $usEu = [
            ['S', 96, 66, 21], ['M', 102, 69, 22], ['L', 108, 72, 23],
            ['XL', 114, 75, 24], ['XXL', 120, 78, 25],
        ];

        // Atasan: lingkar dada, panjang baju, panjang lengan
        foreach (['Kaos Polos', 'Kaos Polo', 'Kemeja PDH'] as $model) {
            $tambahan = $model === 'Kemeja PDH' ? 36 : 0;
            foreach ($indonesia as [$n, $ld, $pb, $pl]) {
                $this->simpan('atasan', $model, 'indonesia', $n, ['lingkar_dada' => $ld, 'panjang_baju' => $pb, 'panjang_lengan' => $pl + $tambahan]);
            }
            foreach ($usEu as [$n, $ld, $pb, $pl]) {
                $this->simpan('atasan', $model, 'us_eu', $n, ['lingkar_dada' => $ld, 'panjang_baju' => $pb, 'panjang_lengan' => $pl + $tambahan]);
            }
        }

        // Bawahan: lingkar pinggang, lingkar pinggul, panjang bawahan (nilai contoh)
        $bawahan = [['S', 74, 94, 98], ['M', 78, 98, 100], ['L', 82, 102, 102], ['XL', 86, 106, 104], ['XXL', 90, 110, 106]];
        foreach (['Celana Panjang'] as $model) {
            foreach ($bawahan as [$n, $pg, $pl, $pj]) {
                $this->simpan('bawahan', $model, 'indonesia', $n, ['lingkar_pinggang' => $pg, 'lingkar_pinggul' => $pl, 'panjang_bawahan' => $pj]);
                $this->simpan('bawahan', $model, 'us_eu', $n, ['lingkar_pinggang' => $pg - 2, 'lingkar_pinggul' => $pl - 2, 'panjang_bawahan' => $pj]);
            }
        }

        // Terusan: lingkar dada, lingkar pinggang, panjang baju, panjang lengan
        $terusan = [['S', 88, 70, 100, 20], ['M', 92, 74, 102, 21], ['L', 96, 78, 104, 22], ['XL', 100, 82, 106, 23]];
        foreach ($terusan as [$n, $ld, $pg, $pb, $pl]) {
            $this->simpan('terusan', 'Dress', 'indonesia', $n, ['lingkar_dada' => $ld, 'lingkar_pinggang' => $pg, 'panjang_baju' => $pb, 'panjang_lengan' => $pl]);
            $this->simpan('terusan', 'Dress', 'us_eu', $n, ['lingkar_dada' => $ld - 2, 'lingkar_pinggang' => $pg - 2, 'panjang_baju' => $pb, 'panjang_lengan' => $pl]);
        }
    }

    /** @param array<string,float|int> $dimensi */
    protected function simpan(string $kategori, string $model, string $standar, string $nama, array $dimensi): void
    {
        MasterSize::updateOrCreate(
            ['kategori_produk' => $kategori, 'jenis_produk' => $model, 'standar_ukuran' => $standar, 'nama_ukuran' => $nama],
            $dimensi + ['status_aktif' => true]
        );
    }
}