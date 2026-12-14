<?php

namespace Tests\Feature;

use App\Models\MasterSize;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/** Aturan bisnis PRD: Deal langsung, layak teknis Makloon, BR-13, BR-22, BR-24. */
class PrdRulesTest extends TestCase
{
    use RefreshDatabase;

    protected function siapkan(): array
    {
        $this->seed(DatabaseSeeder::class);

        return [
            User::where('role', 'admin')->firstOrFail(),
            User::where('email', 'pelanggan@konveksi.test')->firstOrFail(),
            Order::where('kode_order', 'PO-2026-020')->firstOrFail(),
        ];
    }

    public function test_deal_ditolak_bila_desain_belum_acc(): void
    {
        [$admin, , $order] = $this->siapkan();
        $order->designs()->update(['status_desain' => 'menunggu_review']);
        $order->update(['tanggal_deal' => null, 'status_order' => 'menunggu_desain']);

        $this->actingAs($admin)->post(route('admin.deals.store', $order), [
            'harga' => $order->sizes->mapWithKeys(fn ($s) => [$s->id => 100000])->all(),
            'metode_pengiriman' => 'ambil_sendiri',
            'tanggal_tenggat' => now()->addDays(10)->toDateString(),
        ])->assertSessionHasErrors('aksi');

        $this->assertFalse($order->fresh()->sudahDeal());
    }

    public function test_deal_tercatat_langsung_oleh_admin_setelah_acc(): void
    {
        [$admin, , $order] = $this->siapkan();
        $order->update(['tanggal_deal' => null, 'status_order' => 'acc_desain']);

        $this->actingAs($admin)->post(route('admin.deals.store', $order), [
            'harga' => $order->sizes->mapWithKeys(fn ($s) => [$s->id => 100000])->all(),
            'metode_pengiriman' => 'ambil_sendiri',
            'tanggal_tenggat' => now()->addDays(10)->toDateString(),
        ])->assertSessionHasNoErrors();

        $this->assertTrue($order->fresh()->sudahDeal());
        $this->assertSame('deal', $order->fresh()->status_order);
    }

    public function test_pelanggan_tidak_bisa_acc_makloon_sebelum_layak_teknis(): void
    {
        [$admin, $pelanggan, $order] = $this->siapkan();
        $order->designs()->delete();
        $order->update(['jenis_pesanan' => 'makloon', 'tanggal_deal' => null, 'status_order' => 'cek_file']);
        $desain = $order->designs()->create([
            'uploaded_by' => $pelanggan->id, 'tipe_file' => 'file_produksi_makloon', 'versi' => 1,
            'link_eksternal' => 'https://drive.google.com/x', 'status_desain' => 'menunggu_review',
        ]);

        $this->actingAs($pelanggan)->post(route('customer.designs.acc', $desain))->assertSessionHasErrors('aksi');
        $this->assertSame('menunggu_review', $desain->fresh()->status_desain);

        $this->actingAs($admin)->post(route('admin.designs.acc', $desain))->assertSessionHasNoErrors();
        $this->assertSame('layak_teknis', $desain->fresh()->status_desain);

        $this->actingAs($pelanggan)->post(route('customer.designs.acc', $desain))->assertSessionHasNoErrors();
        $this->assertSame('acc_final', $desain->fresh()->status_desain);
    }

    public function test_kebutuhan_bahan_ditolak_sebelum_dp_terpenuhi(): void
    {
        [$admin, , $order] = $this->siapkan();
        $order->payments()->delete();
        $order->update(['status_pembayaran' => 'belum_bayar']);

        $this->actingAs($admin)->post(route('admin.order-materials.store', $order), [
            'nama_bahan' => 'Kancing', 'kategori_bahan' => 'aksesoris', 'jumlah_kebutuhan' => 100,
            'satuan' => 'pcs', 'sumber_bahan' => 'belanja_konveksi',
        ])->assertSessionHasErrors('aksi');
    }

    public function test_belanja_bertahap_tidak_boleh_melebihi_sisa(): void
    {
        [$admin, , $order] = $this->siapkan();
        $bahan = $order->materials()->create([
            'nama_bahan' => 'Kancing', 'kategori_bahan' => 'aksesoris', 'jumlah_kebutuhan' => 100,
            'satuan' => 'pcs', 'sumber_bahan' => 'belanja_konveksi', 'status_pengadaan' => 'perlu_dibeli',
        ]);

        $this->actingAs($admin)->post(route('admin.shopping.bought'), [
            'ids' => [$bahan->id], 'items' => [$bahan->id => ['jumlah_dibeli' => 60, 'biaya_belanja' => 30000]],
        ])->assertSessionHasNoErrors();
        $this->assertSame('dibeli_sebagian', $bahan->fresh()->status_pengadaan);

        $this->actingAs($admin)->post(route('admin.shopping.bought'), [
            'ids' => [$bahan->id], 'items' => [$bahan->id => ['jumlah_dibeli' => 50, 'biaya_belanja' => 25000]],
        ])->assertSessionHasErrors('aksi');

        $this->actingAs($admin)->post(route('admin.shopping.bought'), [
            'ids' => [$bahan->id], 'items' => [$bahan->id => ['jumlah_dibeli' => 40, 'biaya_belanja' => 20000]],
        ])->assertSessionHasNoErrors();
        $this->assertSame('terpenuhi', $bahan->fresh()->status_pengadaan);
    }

    public function test_kerusakan_baru_terlihat_pelanggan_setelah_penyesuaian(): void
    {
        [$admin, , $order] = $this->siapkan();
        $bahan = $order->materials()->first();

        $this->actingAs($admin)->post(route('admin.damage.store', $bahan), [
            'foto_kerusakan' => UploadedFile::fake()->create('rusak.jpg', 20, 'image/jpeg'),
            'jumlah_rusak' => 5, 'catatan_kerusakan' => 'Cacat tenun',
        ])->assertSessionHasNoErrors();
        $this->assertFalse($order->fresh()->kerusakanTerlihatPelanggan());

        $this->actingAs($admin)->post(route('admin.damage.adjust', $order), [
            'jumlah_akhir' => $order->sizes->mapWithKeys(fn ($s) => [$s->id => $s->jumlah_awal - 1])->all(),
        ])->assertSessionHasNoErrors();
        $this->assertTrue($order->fresh()->kerusakanTerlihatPelanggan());
    }

    public function test_serah_terima_ditolak_bila_masih_ada_perbaikan(): void
    {
        [$admin, , $order] = $this->siapkan();
        foreach (['potong', 'jahit'] as $tahap) {
            $order->logs()->create(['updated_by' => $admin->id, 'tahapan' => $tahap]);
        }
        $this->actingAs($admin)->post(route('admin.qc.store', $order), [
            'jumlah_lolos' => 47, 'jumlah_perbaikan' => 3, 'jumlah_reject' => 0,
        ])->assertSessionHasNoErrors();
        $order->update(['status_pembayaran' => 'lunas']);

        $this->actingAs($admin)->post(route('admin.shipping.handover', $order), [
            'ekspedisi' => 'JNE', 'info_resi_kurir' => '123',
            'bukti' => UploadedFile::fake()->create('resi.pdf', 10),
        ])->assertSessionHasErrors('aksi');

        // QC ulang tanpa perbaikan => serah terima terbuka dan status menjadi 'dikirim' (kurir)
        $this->actingAs($admin)->post(route('admin.qc.store', $order), [
            'jumlah_lolos' => 50, 'jumlah_perbaikan' => 0, 'jumlah_reject' => 0,
        ])->assertSessionHasNoErrors();

        $this->actingAs($admin)->post(route('admin.shipping.handover', $order), [
            'ekspedisi' => 'JNE', 'info_resi_kurir' => '123',
            'bukti' => UploadedFile::fake()->create('resi.pdf', 10),
        ])->assertSessionHasNoErrors();
        $this->assertSame('dikirim', $order->fresh()->status_order);
    }

    public function test_pelanggan_mengonfirmasi_penerimaan_menyelesaikan_pesanan(): void
    {
        [, $pelanggan, $order] = $this->siapkan();
        $order->update(['status_order' => 'dikirim']);

        $this->actingAs($pelanggan)->post(route('customer.orders.receive', $order))->assertSessionHasNoErrors();
        $this->assertSame('selesai', $order->fresh()->status_order);
    }

    public function test_master_ukuran_yang_dipakai_tidak_dapat_dihapus(): void
    {
        [$admin, , $order] = $this->siapkan();
        $dipakai = MasterSize::findOrFail($order->sizes->first()->master_size_id);

        $this->actingAs($admin)->delete(route('admin.sizes.destroy', $dipakai))->assertSessionHasErrors('aksi');
        $this->assertDatabaseHas('master_sizes', ['id' => $dipakai->id]);

        $bebas = MasterSize::where('jenis_produk', 'Celana Panjang')->firstOrFail();
        $this->actingAs($admin)->delete(route('admin.sizes.destroy', $bebas))->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('master_sizes', ['id' => $bebas->id]);
    }
}