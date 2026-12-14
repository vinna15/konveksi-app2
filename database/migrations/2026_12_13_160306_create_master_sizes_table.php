<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tabel 3: MASTER_SIZES (patokan ukuran standar)
        Schema::create('master_sizes', function (Blueprint $table) {
            $table->id();
            $table->enum('kategori_produk', ['atasan', 'bawahan', 'terusan'])->default('atasan');
            $table->string('jenis_produk', 100); // model pakaian
            $table->enum('standar_ukuran', ['indonesia', 'us_eu']);
            $table->string('nama_ukuran', 20);
            // Dimensi (cm) bersifat opsional per kategori (lihat config/konveksi.php 'dimensi')
            $table->decimal('lingkar_dada', 5, 2)->nullable();
            $table->decimal('panjang_baju', 5, 2)->nullable();
            $table->decimal('panjang_lengan', 5, 2)->nullable();
            $table->decimal('lingkar_pinggang', 5, 2)->nullable();
            $table->decimal('lingkar_pinggul', 5, 2)->nullable();
            $table->decimal('panjang_bawahan', 5, 2)->nullable();
            $table->boolean('status_aktif')->default(true);
            $table->timestamps();

            $table->unique(['kategori_produk', 'jenis_produk', 'standar_ukuran', 'nama_ukuran'], 'master_sizes_unik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('master_sizes');
    }
};