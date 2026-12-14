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
            $table->decimal('jumlah_kebutuhan', 10, 2);
            $table->string('satuan', 20)->default('meter');
            $table->decimal('jumlah_dibeli', 10, 2)->default(0);
            $table->enum('sumber_bahan', ['belanja_konveksi', 'bawaan_pelanggan']);
            $table->decimal('biaya_belanja', 12, 2)->default(0);
            $table->string('foto_nota', 255)->nullable();
            $table->decimal('jumlah_rusak', 10, 2)->default(0);
            $table->string('foto_kerusakan', 255)->nullable();
            $table->text('catatan_kerusakan')->nullable();
            $table->enum('status_pengadaan', ['perlu_dibeli', 'dibeli_sebagian', 'terpenuhi', 'diterima_dari_pelanggan'])->default('perlu_dibeli');
            $table->timestamps();

            $table->index('status_pengadaan');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_materials');
    }
};