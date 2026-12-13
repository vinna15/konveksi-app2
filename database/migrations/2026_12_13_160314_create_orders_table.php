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
            $table->string('jenis_produk', 100);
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
            $table->enum('status_pembayaran', ['belum_bayar', 'dp_sebagian', 'dp_lunas', 'lunas'])->default('belum_bayar');
            $table->enum('status_order', [
                'menunggu_desain', 'cek_file', 'revisi', 'acc_desain', 'appointment',
                'pembuatan_sample', 'proses_produksi', 'selesai', 'batal',
            ])->default('menunggu_desain');
            $table->date('tanggal_tenggat')->nullable();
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