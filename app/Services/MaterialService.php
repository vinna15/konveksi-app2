<?php

namespace App\Services;

use App\Models\MasterMaterial;
use App\Models\Order;
use App\Models\OrderMaterial;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Kebutuhan bahan baku per pesanan (UC-07) dan belanja bertahap (UC-08).
 * sisa = jumlah_kebutuhan - jumlah_dibeli (PRD 3.4).
 */
class MaterialService
{
    /** BR-13 / AC35: hanya setelah Deal dan DP terpenuhi. */
    public function tambah(Order $order, array $data): OrderMaterial
    {
        $this->pastikan($order->bolehInputBahan(), 'Kebutuhan bahan baru dapat dicatat setelah Deal dan DP terpenuhi.');
        $this->pastikan(! in_array($order->status_order, ['selesai', 'batal', 'dikirim'], true), 'Pesanan sudah ditutup.');

        $data = $this->lengkapi($data);
        $bawaan = $data['sumber_bahan'] === 'bawaan_pelanggan';

        return $order->materials()->create($data + [
            'jumlah_dibeli' => 0,
            'status_pengadaan' => $bawaan ? 'diterima_dari_pelanggan' : 'perlu_dibeli',
        ]);
    }

    public function ubah(OrderMaterial $bahan, array $data): OrderMaterial
    {
        $data = $this->lengkapi($data);

        $this->pastikan(
            $data['jumlah_kebutuhan'] >= $bahan->jumlah_dibeli || $data['sumber_bahan'] === 'bawaan_pelanggan',
            'Kebutuhan tidak boleh lebih kecil dari jumlah yang sudah dibeli ('.$bahan->jumlah_dibeli.').'
        );
        $this->pastikan(
            $data['sumber_bahan'] === $bahan->sumber_bahan || $bahan->jumlah_dibeli <= 0,
            'Sumber bahan tidak dapat diubah setelah ada pembelian.'
        );

        $bahan->update($data);
        $bahan->refresh()->segarkanStatus();

        return $bahan;
    }

    public function hapus(OrderMaterial $bahan): void
    {
        $this->pastikan($bahan->jumlah_dibeli <= 0 && $bahan->jumlah_rusak <= 0, 'Bahan yang sudah dibeli atau dilaporkan rusak tidak dapat dihapus.');
        $bahan->delete();
    }

    /**
     * Catat pembelian bertahap. Jumlah dibeli & biaya diakumulasi; nota menyimpan unggahan terbaru
     * (struktur 9 entitas PRD hanya memiliki satu kolom foto_nota). Jumlah tidak boleh melebihi sisa.
     */
    public function catatBelanja(OrderMaterial $bahan, float $jumlah, float $biaya, ?string $merekAktual, ?UploadedFile $nota): OrderMaterial
    {
        $this->pastikan($bahan->sumber_bahan === 'belanja_konveksi', 'Bahan bawaan pelanggan tidak dibelanjakan.');
        $this->pastikan($jumlah > 0, 'Jumlah dibeli harus lebih dari 0.');
        $this->pastikan($jumlah <= $bahan->sisaBeli() + 0.00001, "Jumlah dibeli ({$jumlah}) melebihi sisa kebutuhan ({$bahan->sisaBeli()} {$bahan->satuan}).");

        return DB::transaction(function () use ($bahan, $jumlah, $biaya, $merekAktual, $nota) {
            $bahan->update([
                'jumlah_dibeli' => round($bahan->jumlah_dibeli + $jumlah, 2),
                'biaya_belanja' => round($bahan->biaya_belanja + $biaya, 2),
                'merek_bahan' => filled($merekAktual) ? $merekAktual : $bahan->merek_bahan,
                'foto_nota' => $nota?->store("orders/{$bahan->order_id}/nota", 'public') ?? $bahan->foto_nota,
            ]);
            $bahan->refresh()->segarkanStatus();

            return $bahan;
        });
    }

    /** Bila memilih dari katalog dan nama kosong, isi nama, merek & satuan dari katalog. */
    protected function lengkapi(array $data): array
    {
        if (! empty($data['material_id'])) {
            $master = MasterMaterial::find($data['material_id']);
            $data['nama_bahan'] = $data['nama_bahan'] ?: $master?->nama_bahan;
            $data['merek_bahan'] = $data['merek_bahan'] ?: $master?->merek_default;
            $data['satuan'] = $data['satuan'] ?: ($master?->satuan_ukur ?? 'meter');
        }

        return $data;
    }

    protected function pastikan(mixed $kondisi, string $pesan): void
    {
        if (! $kondisi) {
            throw ValidationException::withMessages(['aksi' => $pesan]);
        }
    }
}