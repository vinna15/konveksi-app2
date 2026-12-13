<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tabel 10: PRODUCTION_LOGS (progres tahapan produksi, sample & hasil QC)
        Schema::create('production_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('updated_by')->constrained('users')->restrictOnDelete();
            $table->enum('tahapan', [
                'pembuatan_sample', 'revisi_sample', 'acc_sample',
                'potong', 'sablon_bordir', 'jahit', 'qc', 'selesai',
            ]);
            $table->string('foto_progres', 255)->nullable();
            $table->unsignedInteger('jumlah_lolos')->nullable();
            $table->unsignedInteger('jumlah_perbaikan')->nullable();
            $table->unsignedInteger('jumlah_reject')->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'tahapan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('production_logs');
    }
};