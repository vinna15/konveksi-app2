<?php

namespace Database\Seeders;

use App\Models\MasterSize;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Database\Seeder;

/** Satu pesanan contoh (PO-2026-020) sesuai ilustrasi dokumen: total Rp 5.920.000, DP Rp 3.000.000. */
class DemoOrderSeeder extends Seeder
{
    public function run(OrderService $service): void
    {
        $pelanggan = User::where('email', 'pelanggan@konveksi.test')->first();
        if (! $pelanggan || Order::where('kode_order', 'PO-2026-020')->exists()) {
            return;
        }

        $order = Order::create([
            'customer_id' => $pelanggan->id,
            'kode_order' => 'PO-2026-020',
            'jenis_pesanan' => 'po_penuh',
            'jenis_produk' => 'Kemeja PDH',
            'warna_utama' => 'Navy',
            'preferensi_nama_bahan' => 'Kain Kemeja Oxford',
            'preferensi_merek_bahan' => 'Rekomendasi Konveksi',
            'butuh_sample' => true,
            'biaya_sample_awal' => 200000,
            'biaya_sample' => 200000,
            'biaya_ongkir' => 120000,
            'metode_pengiriman' => 'diantar_kurir',
            'alamat_pengiriman' => 'Jl. Contoh No. 1, Bandung',
            'status_order' => 'proses_produksi',
            'status_pembayaran' => 'belum_bayar',
            'tanggal_tenggat' => now()->addDays(14)->toDateString(),
        ]);

        foreach ([['M', 20, 110000], ['L', 20, 110000], ['XXL', 10, 120000]] as [$ukuran, $jml, $harga]) {
            $master = MasterSize::where(['jenis_produk' => 'Kemeja PDH', 'standar_ukuran' => 'indonesia', 'nama_ukuran' => $ukuran])->first();
            $order->sizes()->create([
                'master_size_id' => $master?->id,
                'standar_ukuran' => 'indo',
                'ukuran' => $ukuran,
                'varian' => 'Lengan Panjang',
                'lingkar_dada' => $master?->lingkar_dada,
                'panjang_baju' => $master?->panjang_baju,
                'panjang_lengan' => $master?->panjang_lengan,
                'jumlah_awal' => $jml,
                'jumlah_akhir' => $jml,
                'harga_satuan' => $harga,
            ]);
        }

        $order->appointment()->create([
            'tanggal_temu' => now()->subDays(3)->toDateString(),
            'jam_temu' => '10:00',
            'metode_temu' => 'datang_ke_konveksi',
            'status_appointment' => 'selesai',
        ]);

        $order->payments()->create([
            'jenis_pembayaran' => 'dp',
            'nominal_bayar' => 3000000,
            'metode_bayar' => 'transfer_bank',
            'tanggal_bayar' => now()->subDays(2),
            'status_verifikasi' => 'valid',
        ]);

        // Subtotal = 5.600.000; status pembayaran jadi dp_lunas (DP min = 2.800.000 + 200.000).
        $service->hitungUlang($order);
    }
}