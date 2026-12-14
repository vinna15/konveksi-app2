<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\ProductionLog;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderCalculationTest extends TestCase
{
    use RefreshDatabase;

    public function test_perhitungan_contoh_dokumen(): void
    {
        $this->seed(DatabaseSeeder::class);
        $order = Order::where('kode_order', 'PO-2026-020')->firstOrFail();

        $this->assertSame(50, (int) $order->jumlah_total);
        $this->assertEquals(5600000, $order->biaya_produksi);
        $this->assertEquals(5920000, $order->hitungGrandTotal());
        $this->assertEquals(3000000, $order->hitungDPMinimal());
        $this->assertEquals(2920000, $order->sisaPelunasan());
        $this->assertSame('dp_terpenuhi', $order->status_pembayaran);
    }

    public function test_validasi_qc_harus_sama_dengan_total(): void
    {
        $this->assertTrue(ProductionLog::validasiHasilQC(40, 6, 4, 50));
        $this->assertFalse(ProductionLog::validasiHasilQC(40, 6, 3, 50));
    }
}