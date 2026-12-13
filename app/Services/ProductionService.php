<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderMaterial;
use App\Models\ProductionLog;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Sample (maks. 2x revisi gratis), tahapan produksi, dokumentasi bahan rusak,
 * Quality Control, ongkir, dan serah terima.
 */
class ProductionService
{
    public function __construct(protected OrderService $orders)
    {
    }

    /* --------------------------------------------------------------- Sample */

    public function unggahSample(Order $order, User $admin, UploadedFile $foto, ?string $keterangan): ProductionLog
    {
        $this->pastikan($order->status_order === 'pembuatan_sample', 'Pesanan tidak sedang dalam tahap pembuatan sample.');
        $this->pastikan(! $order->sampleMenungguReview(), 'Sample sebelumnya masih menunggu keputusan pelanggan.');
        $this->pastikan(! $order->butuhBiayaTambahanSample(), 'Catat dulu biaya tambahan sample (revisi di atas kuota gratis).');

        return $order->logs()->create([
            'updated_by' => $admin->id,
            'tahapan' => 'pembuatan_sample',
            'foto_progres' => $foto->store("orders/{$order->id}/progress", 'public'),
            'keterangan' => $keterangan,
        ]);
    }

    /** Pelanggan menyetujui sample => buka kunci potong massal. */
    public function accSample(Order $order, User $pelanggan): ProductionLog
    {
        $this->pastikan($order->sampleMenungguReview(), 'Tidak ada sample yang menunggu persetujuan.');

        return DB::transaction(function () use ($order, $pelanggan) {
            $log = $order->logs()->create([
                'updated_by' => $pelanggan->id,
                'tahapan' => 'acc_sample',
                'keterangan' => 'Sample disetujui pelanggan.',
            ]);
            $order->update(['status_order' => 'proses_produksi']);

            return $log;
        });
    }

    /**
     * Pelanggan meminta revisi sample. Kuota gratis 2x: counter bertambah sampai 2.
     * Revisi berikutnya tetap dicatat tetapi berbayar (Admin menginput biaya tambahan).
     */
    public function mintaRevisiSample(Order $order, User $pelanggan, string $catatan): ProductionLog
    {
        $this->pastikan($order->sampleMenungguReview(), 'Tidak ada sample yang menunggu keputusan.');

        return DB::transaction(function () use ($order, $pelanggan, $catatan) {
            $gratis = $order->jumlah_revisi_sample < config('konveksi.kuota_revisi_sample_gratis');
            if ($gratis) {
                $order->increment('jumlah_revisi_sample');
            }

            return $order->logs()->create([
                'updated_by' => $pelanggan->id,
                'tahapan' => 'revisi_sample',
                'keterangan' => $catatan,
            ]);
        });
    }

    /** Admin mencatat biaya tambahan sample (revisi ke-3 dst.) => menambah biaya_sample & total tagihan. */
    public function catatBiayaTambahanSample(Order $order, float $nominal): Order
    {
        $this->pastikan($order->butuhBiayaTambahanSample(), 'Tidak ada revisi berbayar yang menunggu biaya tambahan.');
        $this->pastikan($nominal > 0, 'Nominal harus lebih dari 0.');

        return DB::transaction(function () use ($order, $nominal) {
            $order->update(['biaya_sample' => round($order->biaya_sample + $nominal, 2)]);

            $log = $order->logSampleTerakhir();
            $log->update(['keterangan' => trim($log->keterangan.' '.Order::PENANDA_BIAYA_SAMPLE.': '
                .\App\Support\Format::rupiah($nominal).']')]);

            return $this->orders->segarkanStatusPembayaran($order);
        });
    }

    /* ----------------------------------------------------- Tahapan produksi */

    public function catatTahapan(Order $order, User $admin, string $tahapan, ?UploadedFile $foto, ?string $keterangan): ProductionLog
    {
        $this->pastikan($order->status_order === 'proses_produksi', 'Produksi belum dibuka (menunggu DP lunas / sample di-ACC).');
        $this->pastikan(in_array($tahapan, ['potong', 'sablon_bordir', 'jahit'], true), 'Tahapan tidak dikenal.');

        if ($tahapan !== 'potong') {
            $this->pastikan($order->logTahapan('potong') !== null, 'Tahap potong harus dicatat lebih dulu.');
        }

        return $order->logs()->create([
            'updated_by' => $admin->id,
            'tahapan' => $tahapan,
            'foto_progres' => $foto?->store("orders/{$order->id}/progress", 'public'),
            'keterangan' => $keterangan,
        ]);
    }

    /* ----------------------------------------------------------------- QC */

    public function catatQc(Order $order, User $admin, int $lolos, int $perbaikan, int $reject,
        ?string $keterangan, ?UploadedFile $foto): ProductionLog
    {
        $this->pastikan($order->status_order === 'proses_produksi', 'QC hanya pada pesanan yang sedang diproduksi.');
        $this->pastikan($order->logTahapan('jahit') !== null, 'Catat tahap jahit terlebih dulu sebelum QC.');

        if (! ProductionLog::validasiHasilQC($lolos, $perbaikan, $reject, $order->jumlah_total)) {
            throw ValidationException::withMessages([
                'jumlah_lolos' => "Lolos + perbaikan + reject (".($lolos + $perbaikan + $reject).") harus sama dengan total kuantitas akhir pesanan ({$order->jumlah_total}).",
            ]);
        }

        return $order->logs()->create([
            'updated_by' => $admin->id,
            'tahapan' => 'qc',
            'foto_progres' => $foto?->store("orders/{$order->id}/progress", 'public'),
            'jumlah_lolos' => $lolos,
            'jumlah_perbaikan' => $perbaikan,
            'jumlah_reject' => $reject,
            'keterangan' => $keterangan,
        ]);
    }

    /* ------------------------------------------------------- Bahan rusak */

    public function dokumentasiKerusakan(OrderMaterial $bahan, UploadedFile $foto, string $jumlahRusak, string $catatan): OrderMaterial
    {
        $order = $bahan->order;
        $this->pastikan(! $order->sudahQc(), 'Pesanan sudah melewati QC.');
        $this->pastikan(! in_array($order->status_order, ['selesai', 'batal'], true), 'Pesanan sudah ditutup.');

        $bahan->update([
            'jumlah_rusak' => $jumlahRusak,
            'foto_kerusakan' => $foto->store("orders/{$order->id}/damage", 'public'),
            'catatan_kerusakan' => $catatan,
            'status_pengadaan' => 'bahan_rusak',
        ]);

        return $bahan;
    }

    /**
     * Sesuaikan jumlah_akhir per ukuran sesuai kapasitas kain layak potong.
     * Total produksi, biaya produksi dan sisa pelunasan dihitung ulang otomatis.
     *
     * @param  array<int,int|string>  $jumlahAkhir  [order_size_id => jumlah_akhir]
     */
    public function sesuaikanKuantitas(Order $order, array $jumlahAkhir): Order
    {
        $this->pastikan($order->materials()->where('status_pengadaan', 'bahan_rusak')->exists(), 'Dokumentasikan bahan rusak terlebih dahulu.');
        $this->pastikan(! $order->sudahQc(), 'Pesanan sudah melewati QC.');
        $this->pastikan($order->sudahDeal(), 'Penyesuaian dilakukan setelah Deal.');

        return DB::transaction(function () use ($order, $jumlahAkhir) {
            foreach ($order->sizes as $size) {
                if (! array_key_exists($size->id, $jumlahAkhir)) {
                    continue;
                }
                $baru = (int) $jumlahAkhir[$size->id];
                $this->pastikan($baru >= 0 && $baru <= $size->jumlah_awal, "Jumlah akhir ukuran {$size->ukuran} harus 0 sampai {$size->jumlah_awal}.");
                $size->update(['jumlah_akhir' => $baru]);
            }

            return $this->orders->hitungUlang($order->refresh());
        });
    }

    /* ---------------------------------------------------- Pengiriman / serah terima */

    /** Ongkir diinput Admin setelah paket ditimbang pasca-QC, sebelum pelunasan. */
    public function setOngkir(Order $order, float $ongkir): Order
    {
        $this->pastikan($order->sudahQc(), 'Ongkir diinput setelah QC selesai.');
        $this->pastikan($order->metode_pengiriman === 'diantar_kurir', 'Pesanan ini diambil sendiri (ongkir Rp 0).');
        $this->pastikan($order->status_order === 'proses_produksi', 'Pesanan sudah ditutup.');

        $order->update(['biaya_ongkir' => round($ongkir, 2)]);

        return $this->orders->segarkanStatusPembayaran($order);
    }

    /** Tombol serah terima/kirim terkunci sampai status pembayaran Lunas. */
    public function serahTerima(Order $order, User $admin, ?string $resi, ?UploadedFile $bukti): ProductionLog
    {
        $this->pastikan($order->status_order === 'proses_produksi', 'Pesanan tidak dalam tahap siap serah terima.');
        $this->pastikan($order->sudahQc(), 'QC belum dicatat.');
        $this->pastikan($order->status_pembayaran === 'lunas', 'Serah terima terkunci sampai pembayaran Lunas.');

        $diantar = $order->metode_pengiriman === 'diantar_kurir';
        $this->pastikan(! $diantar || filled($resi), 'Isi nama ekspedisi dan nomor resi.');

        return DB::transaction(function () use ($order, $admin, $resi, $bukti, $diantar) {
            $order->update([
                'status_order' => 'selesai',
                'info_resi_kurir' => $diantar ? $resi : null,
            ]);

            return $order->logs()->create([
                'updated_by' => $admin->id,
                'tahapan' => 'selesai',
                'foto_progres' => $bukti?->store("orders/{$order->id}/progress", 'public'),
                'keterangan' => $diantar ? "Dikirim: {$resi}" : 'Diambil sendiri oleh pelanggan.',
            ]);
        });
    }

    protected function pastikan(mixed $kondisi, string $pesan): void
    {
        if (! $kondisi) {
            throw ValidationException::withMessages(['aksi' => $pesan]);
        }
    }
}