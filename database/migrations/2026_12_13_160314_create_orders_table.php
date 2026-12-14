<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tabel 4: ORDERS (induk pesanan PO Penuh & Makloon)
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('preferensi_material_id')->nullable()->constrained('master_materials')->nullOnDelete();
            $table->string('kode_order', 30)->unique();
            $table->enum('jenis_pesanan', ['po_penuh', 'makloon']);
            $table->string('jenis_produk', 150); // ringkasan model pakaian (turunan dari ORDER_SIZES)
            $table->string('warna_utama', 50);
            $table->string('warna_kombinasi', 50)->nullable();
            $table->string('preferensi_nama_bahan', 150)->nullable();
            $table->string('preferensi_merek_bahan', 100)->nullable();
            $table->unsignedInteger('jumlah_total')->default(0);
            $table->boolean('butuh_sample')->default(false);
            $table->unsignedTinyInteger('jumlah_revisi_sample')->default(0);
            $table->decimal('biaya_produksi', 12, 2)->default(0);
            // PENYIMPANGAN KECIL dari kamus data: dibutuhkan agar rumus DP
            // "50% x Biaya Produksi + Biaya Sample AWAL" tidak berubah ketika
            // biaya tambahan sample (revisi > 2x) menaikkan biaya_sample.
            $table->decimal('biaya_sample_awal', 12, 2)->default(0);
            $table->decimal('biaya_sample', 12, 2)->default(0);
            $table->decimal('biaya_ongkir', 12, 2)->default(0);
            $table->enum('metode_pengiriman', ['ambil_sendiri', 'diantar_kurir'])->default('ambil_sendiri');
            $table->text('alamat_pengiriman')->nullable();
            $table->string('info_resi_kurir', 150)->nullable();
            $table->enum('status_pembayaran', ['belum_bayar', 'dp_sebagian', 'dp_terpenuhi', 'lunas'])->default('belum_bayar');
            $table->enum('status_order', [
                'menunggu_desain', 'cek_file', 'revisi', 'layak_teknis', 'acc_desain', 'deal',
                'pembuatan_sample', 'proses_produksi', 'dikirim', 'selesai', 'batal',
            ])->default('menunggu_desain');
            $table->date('tanggal_tenggat')->nullable();
            // Deal dicatat langsung oleh Admin (PRD FR-05 / UC-05)
            $table->timestamp('tanggal_deal')->nullable();
            $table->text('catatan_deal')->nullable();
            // Notifikasi kerusakan ke pelanggan: baru terisi setelah dokumentasi + penyesuaian + tagihan (BR-19)
            $table->timestamp('kerusakan_dinotifikasi_at')->nullable();
            // Serah terima / pengiriman (BR-22)
            $table->string('ekspedisi', 100)->nullable();
            $table->string('bukti_serah_terima', 255)->nullable();
            $table->timestamp('tanggal_serah_terima')->nullable();
            $table->timestamp('tanggal_diterima')->nullable();
            $table->timestamps();

            $table->index('status_order');
            $table->index('tanggal_tenggat');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};