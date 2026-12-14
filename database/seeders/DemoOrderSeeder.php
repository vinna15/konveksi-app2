<?php

namespace Database\Seeders;

use App\Models\MasterSize;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Database\Seeder;

/**
 * Dua pesanan contoh:
 *  - PO-2026-020: desain ACC, Deal, DP terpenuhi, sample sudah di-ACC pelanggan, produksi berjalan.
 *    Total Rp 5.920.000, DP Rp 3.000.000.
 *  - PO-2026-021: DP terpenuhi, sedang tahap pembuatan sample (form "Unggah Hasil Sample" tampil di halaman Produksi Admin).
 */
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
            'tanggal_deal' => now()->subDays(3),
            'catatan_deal' => 'Deal contoh dicatat langsung oleh Admin.',
            'status_order' => 'proses_produksi',
            'status_pembayaran' => 'belum_bayar',
            'tanggal_tenggat' => now()->addDays(14)->toDateString(),
        ]);

        foreach ([['M', 20, 110000], ['L', 20, 110000], ['XXL', 10, 120000]] as [$ukuran, $jml, $harga]) {
            $master = MasterSize::where(['kategori_produk' => 'atasan', 'jenis_produk' => 'Kemeja PDH', 'standar_ukuran' => 'indonesia', 'nama_ukuran' => $ukuran])->first();
            $order->sizes()->create([
                'master_size_id' => $master?->id,
                'kategori_produk' => 'atasan',
                'model_pakaian' => 'Kemeja PDH',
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

        // Desain sudah di-ACC final pelanggan (prasyarat Deal).
        $order->designs()->create([
            'uploaded_by' => User::where('role', 'admin')->value('id') ?? $pelanggan->id,
            'tipe_file' => 'mockup_po',
            'versi' => 1,
            'link_eksternal' => 'https://drive.google.com/contoh-mockup',
            'status_desain' => 'acc_final',
        ]);

        // Kebutuhan bahan dicatat Admin setelah Deal + DP terpenuhi (BR-13).
        $order->materials()->create([
            'nama_bahan' => 'Kain Kemeja Oxford',
            'merek_bahan' => 'Rekomendasi Konveksi',
            'kategori_bahan' => 'kain_utama',
            'jumlah_kebutuhan' => 120,
            'satuan' => 'meter',
            'jumlah_dibeli' => 120,
            'sumber_bahan' => 'belanja_konveksi',
            'biaya_belanja' => 3600000,
            'status_pengadaan' => 'terpenuhi',
        ]);

        $order->payments()->create([
            'jenis_pembayaran' => 'dp',
            'nominal_bayar' => 3000000,
            'metode_bayar' => 'transfer_bank',
            'tanggal_bayar' => now()->subDays(2),
            'status_verifikasi' => 'valid',
        ]);

        // Subtotal = 5.600.000; status pembayaran jadi dp_terpenuhi (DP min = 2.800.000 + 200.000).
        $service->hitungUlang($order);

        // Riwayat sample: sudah dibuat Admin lalu di-ACC pelanggan sebelum produksi massal dibuka.
        $adminId = User::where('role', 'admin')->value('id') ?? $pelanggan->id;
        $order->logs()->create([
            'updated_by' => $adminId,
            'tahapan' => 'pembuatan_sample',
            'keterangan' => 'Sample 1 pcs selesai dibuat (data contoh).',
        ]);
        $order->logs()->create([
            'updated_by' => $pelanggan->id,
            'tahapan' => 'acc_sample',
            'keterangan' => 'Sample disetujui pelanggan.',
        ]);

        $this->buatPesananTahapSample($pelanggan, $service);
    }

    /** PO-2026-021: DP terpenuhi, status pembuatan_sample (belum ada hasil sample yang diunggah). */
    private function buatPesananTahapSample(User $pelanggan, OrderService $service): void
    {
        if (Order::where('kode_order', 'PO-2026-021')->exists()) {
            return;
        }

        $order = Order::create([
            'customer_id' => $pelanggan->id,
            'kode_order' => 'PO-2026-021',
            'jenis_pesanan' => 'po_penuh',
            'jenis_produk' => 'Kemeja PDH',
            'warna_utama' => 'Hitam',
            'preferensi_nama_bahan' => 'Kain Kemeja Oxford',
            'preferensi_merek_bahan' => 'Rekomendasi Konveksi',
            'butuh_sample' => true,
            'biaya_sample_awal' => 200000,
            'biaya_sample' => 200000,
            'biaya_ongkir' => 0,
            'metode_pengiriman' => 'ambil_sendiri',
            'tanggal_deal' => now()->subDay(),
            'catatan_deal' => 'Deal contoh (tahap sample).',
            'status_order' => 'pembuatan_sample',
            'status_pembayaran' => 'belum_bayar',
            'tanggal_tenggat' => now()->addDays(21)->toDateString(),
        ]);

        $master = MasterSize::where(['kategori_produk' => 'atasan', 'jenis_produk' => 'Kemeja PDH', 'standar_ukuran' => 'indonesia', 'nama_ukuran' => 'M'])->first();
        $order->sizes()->create([
            'master_size_id' => $master?->id,
            'kategori_produk' => 'atasan',
            'model_pakaian' => 'Kemeja PDH',
            'standar_ukuran' => 'indo',
            'ukuran' => 'M',
            'varian' => 'Lengan Pendek',
            'lingkar_dada' => $master?->lingkar_dada,
            'panjang_baju' => $master?->panjang_baju,
            'panjang_lengan' => $master?->panjang_lengan,
            'jumlah_awal' => 10,
            'jumlah_akhir' => 10,
            'harga_satuan' => 110000,
        ]);

        $order->designs()->create([
            'uploaded_by' => User::where('role', 'admin')->value('id') ?? $pelanggan->id,
            'tipe_file' => 'mockup_po',
            'versi' => 1,
            'link_eksternal' => 'https://drive.google.com/contoh-mockup-2',
            'status_desain' => 'acc_final',
        ]);

        // Subtotal 1.100.000 -> DP min = 550.000 + 200.000 = 750.000; DP 800.000 => dp_terpenuhi.
        $order->payments()->create([
            'jenis_pembayaran' => 'dp',
            'nominal_bayar' => 800000,
            'metode_bayar' => 'transfer_bank',
            'tanggal_bayar' => now()->subHours(20),
            'status_verifikasi' => 'valid',
        ]);

        $service->hitungUlang($order);
    }
}