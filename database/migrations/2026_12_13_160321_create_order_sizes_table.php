<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tabel 5: ORDER_SIZES (rincian multi-ukuran, standar & dimensi cm — snapshot)
        Schema::create('order_sizes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('master_size_id')->nullable()->constrained('master_sizes')->nullOnDelete();
            $table->enum('kategori_produk', ['atasan', 'bawahan', 'terusan'])->default('atasan');
            $table->string('model_pakaian', 100);
            $table->enum('standar_ukuran', ['indo', 'luar_negeri', 'custom']);
            $table->string('ukuran', 20);
            $table->string('varian', 50)->nullable();
            $table->decimal('lingkar_dada', 5, 2)->nullable();
            $table->decimal('panjang_baju', 5, 2)->nullable();
            $table->decimal('panjang_lengan', 5, 2)->nullable();
            $table->decimal('lingkar_pinggang', 5, 2)->nullable();
            $table->decimal('lingkar_pinggul', 5, 2)->nullable();
            $table->decimal('panjang_bawahan', 5, 2)->nullable();
            $table->unsignedInteger('jumlah_awal');
            $table->unsignedInteger('jumlah_akhir');
            $table->decimal('harga_satuan', 12, 2)->default(0);
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_sizes');
    }
};