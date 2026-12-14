<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tabel 6: ORDER_DESIGNS (riwayat versioning desain V1, V2, dst.)
        Schema::create('order_designs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->enum('tipe_file', ['referensi_po', 'mockup_po', 'file_produksi_makloon']);
            $table->unsignedInteger('versi');
            $table->string('file_url', 255)->nullable();
            $table->string('link_eksternal', 255)->nullable();
            $table->text('catatan_revisi')->nullable();
            $table->enum('status_desain', ['menunggu_review', 'minta_revisi', 'layak_teknis', 'acc_final', 'kedaluwarsa'])->default('menunggu_review');
            $table->timestamps();

            $table->index(['order_id', 'tipe_file', 'versi']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_designs');
    }
};