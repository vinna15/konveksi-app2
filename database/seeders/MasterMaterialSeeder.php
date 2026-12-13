<?php

namespace Database\Seeders;

use App\Models\MasterMaterial;
use Illuminate\Database\Seeder;

class MasterMaterialSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            ['Cotton Combed 30s', 'Knitto', 'kain_utama', 'Kg'],
            ['Cotton Combed 24s', 'Knitto', 'kain_utama', 'Kg'],
            ['Drill Nagata', 'Nagata', 'kain_utama', 'Meter'],
            ['Fleece', null, 'kain_utama', 'Kg'],
            ['Kain Kemeja Oxford', null, 'kain_utama', 'Meter'],
            ['Kancing Baju', null, 'aksesoris', 'Lusin'],
            ['Resleting', 'YKK', 'aksesoris', 'Pcs'],
            ['Benang Jahit', null, 'aksesoris', 'Cones'],
            ['Label Merek', null, 'kemasan_label', 'Pcs'],
            ['Plastik Kemasan', null, 'kemasan_label', 'Pcs'],
            ['Tinta Sablon Plastisol', null, 'sablon_bordir', 'Kg'],
            ['Benang Bordir', null, 'sablon_bordir', 'Cones'],
        ];

        foreach ($data as [$nama, $merek, $kategori, $satuan]) {
            MasterMaterial::updateOrCreate(
                ['nama_bahan' => $nama],
                ['merek_default' => $merek, 'kategori_bahan' => $kategori, 'satuan_ukur' => $satuan, 'status_aktif' => true]
            );
        }
    }
}