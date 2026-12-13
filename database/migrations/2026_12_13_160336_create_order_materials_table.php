<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tabel 8: ORDER_MATERIALS (kebutuhan bahan aktual, aksesoris & kerusakan)
        Schema::create('order_materials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('material_id')->nullable()->constrained('master_materials')->nullOnDelete();
            $table->string('nama_bahan', 150);
            $table->string('merek_bahan', 100)->nullable();
            $table->enum('kategori_bahan', ['kain_utama', 'aksesoris', 'kemasan_label', 'sablon_bordir']);
            $table->string('jumlah_kebutuhan', 50);
            $table->enum('sumber_bahan', ['belanja_konveksi', 'bawaan_pelanggan']);
            $table->decimal('biaya_belanja', 12, 2)->default(0);
            $table->string('foto_nota', 255)->nullable();
            $table->string('jumlah_rusak', 50)->default('0');
            $table->string('foto_kerusakan', 255)->nullable();
            $table->text('catatan_kerusakan')->nullable();
            $table->enum('status_pengadaan', ['perlu_dibeli', 'sudah_dibeli', 'diterima_dari_pelanggan', 'bahan_rusak'])->default('perlu_dibeli');
            $table->timestamps();

            $table->index('status_pengadaan');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_materials');
    }
};