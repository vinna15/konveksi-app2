<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tabel 9: PAYMENTS (riwayat DP, termin tambahan & pelunasan)
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->enum('jenis_pembayaran', ['dp', 'termin_tambahan', 'pelunasan']);
            $table->decimal('nominal_bayar', 12, 2);
            $table->enum('metode_bayar', ['transfer_bank', 'tunai', 'qris']);
            $table->string('bukti_transfer', 255)->nullable();
            $table->dateTime('tanggal_bayar');
            $table->enum('status_verifikasi', ['menunggu_cek', 'valid', 'ditolak'])->default('menunggu_cek');
            $table->timestamps();

            $table->index('status_verifikasi');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};