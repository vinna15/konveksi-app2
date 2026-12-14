<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Services\OrderService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** Model pakaian & varian manual ("Lainnya"): wajib memakai standar ukuran Custom. */
class CustomModelTest extends TestCase
{
    use RefreshDatabase;

    private function baris(array $ubah = []): array
    {
        return [array_merge([
            'kategori_produk' => 'atasan',
            'model_pakaian' => 'Seragam Batik',
            'standar_ukuran' => 'custom',
            'ukuran' => 'Custom',
            'varian' => 'Slim Fit',
            'lingkar_dada' => 100,
            'panjang_baju' => 70,
            'jumlah_awal' => 5,
        ], $ubah)];
    }

    public function test_model_dan_varian_manual_tersimpan_dengan_ukuran_custom(): void
    {
        $this->seed(DatabaseSeeder::class);
        $order = Order::where('kode_order', 'PO-2026-020')->firstOrFail();

        app(OrderService::class)->sinkronUkuran($order, $this->baris());

        $baris = $order->fresh()->sizes()->firstOrFail();
        $this->assertSame('Seragam Batik', $baris->model_pakaian);
        $this->assertSame('Slim Fit', $baris->varian);
        $this->assertNull($baris->master_size_id);
        $this->assertSame('Seragam Batik', $order->fresh()->jenis_produk);
    }

    public function test_model_manual_dengan_standar_indonesia_ditolak(): void
    {
        $this->seed(DatabaseSeeder::class);
        $order = Order::where('kode_order', 'PO-2026-020')->firstOrFail();

        $this->expectException(ValidationException::class);

        app(OrderService::class)->sinkronUkuran($order, $this->baris(['standar_ukuran' => 'indo', 'ukuran' => 'M']));
    }
}