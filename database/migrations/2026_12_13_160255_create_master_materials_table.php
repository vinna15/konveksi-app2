<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tabel 2: MASTER_MATERIALS (katalog referensi jenis & merek bahan)
        Schema::create('master_materials', function (Blueprint $table) {
            $table->id();
            $table->string('nama_bahan', 100);
            $table->string('merek_default', 100)->nullable();
            $table->enum('kategori_bahan', ['kain_utama', 'aksesoris', 'kemasan_label', 'sablon_bordir']);
            $table->string('satuan_ukur', 30);
            $table->boolean('status_aktif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('master_materials');
    }
};