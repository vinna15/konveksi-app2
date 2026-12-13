<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/** Akun demo. Semua kata sandi: "password" — WAJIB diganti di produksi. */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $akun = [
            ['nama' => 'Owner Konveksi', 'email' => 'owner@konveksi.test', 'no_hp' => '081200000001', 'role' => User::ROLE_OWNER],
            ['nama' => 'Admin Konveksi', 'email' => 'admin@konveksi.test', 'no_hp' => '081200000002', 'role' => User::ROLE_ADMIN],
            ['nama' => 'Budi Pelanggan', 'email' => 'pelanggan@konveksi.test', 'no_hp' => '081200000003', 'role' => User::ROLE_PELANGGAN],
            ['nama' => 'Sinta Pelanggan', 'email' => 'sinta@konveksi.test', 'no_hp' => '081200000004', 'role' => User::ROLE_PELANGGAN],
        ];

        foreach ($akun as $a) {
            User::updateOrCreate(['email' => $a['email']], $a + ['password' => 'password']);
        }
    }
}