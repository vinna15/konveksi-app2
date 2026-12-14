<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkflowTest extends TestCase
{
    use RefreshDatabase;

    /** Pesanan demo (proses_produksi, DP terpenuhi) + log potong & jahit agar QC boleh diinput. */
    protected function siapkanPesananSiapQc(): array
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('role', 'admin')->firstOrFail();
        $order = Order::where('kode_order', 'PO-2026-020')->firstOrFail();

        foreach (['potong', 'jahit'] as $tahap) {
            $order->logs()->create(['updated_by' => $admin->id, 'tahapan' => $tahap]);
        }

        return [$admin, $order->fresh()];
    }

    public function test_qc_ditolak_bila_jumlah_tidak_sama_dengan_total(): void
    {
        [$admin, $order] = $this->siapkanPesananSiapQc();

        $this->actingAs($admin)->post(route('admin.qc.store', $order), [
            'jumlah_lolos' => 10, 'jumlah_perbaikan' => 0, 'jumlah_reject' => 0,
        ])->assertSessionHasErrors('jumlah_lolos');

        $this->assertFalse($order->fresh()->sudahQc());
    }

    public function test_qc_tersimpan_bila_jumlah_sama_dengan_total(): void
    {
        [$admin, $order] = $this->siapkanPesananSiapQc();

        $this->actingAs($admin)->post(route('admin.qc.store', $order), [
            'jumlah_lolos' => 45, 'jumlah_perbaikan' => 3, 'jumlah_reject' => 2,
        ])->assertSessionHasNoErrors();

        $this->assertTrue($order->fresh()->sudahQc());
    }

    public function test_serah_terima_terkunci_sebelum_lunas(): void
    {
        [$admin, $order] = $this->siapkanPesananSiapQc();

        $this->actingAs($admin)->post(route('admin.qc.store', $order), [
            'jumlah_lolos' => 45, 'jumlah_perbaikan' => 3, 'jumlah_reject' => 2,
        ]);
        $this->assertTrue($order->fresh()->sudahQc(), 'Prasyarat: QC harus tersimpan dulu.');
        $this->assertSame('dp_terpenuhi', $order->fresh()->status_pembayaran);

        $this->actingAs($admin)->post(route('admin.shipping.handover', $order), [
            'ekspedisi' => 'JNE', 'info_resi_kurir' => '123',
            'bukti' => \Illuminate\Http\UploadedFile::fake()->create('resi.pdf', 10),
        ])
            ->assertSessionHasErrors('aksi');

        $this->assertNotSame('selesai', $order->fresh()->status_order);
    }

    public function test_pelanggan_tidak_bisa_melihat_pesanan_orang_lain(): void
    {
        $this->seed(DatabaseSeeder::class);
        $lain = User::where('email', 'sinta@konveksi.test')->firstOrFail();
        $order = Order::where('kode_order', 'PO-2026-020')->firstOrFail();

        $this->actingAs($lain)->get(route('customer.orders.show', $order))->assertForbidden();
    }
}