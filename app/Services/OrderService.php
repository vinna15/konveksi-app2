<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\MasterMaterial;
use App\Models\MasterSize;
use App\Models\Order;
use App\Models\OrderDesign;
use App\Models\OrderMaterial;
use App\Models\OrderSize;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Logika bisnis pesanan: pembuatan, multi-ukuran, versioning desain, appointment, Deal,
 * perhitungan DP/pelunasan, dan penyalinan bahan utama ke kebutuhan bahan baku.
 */
class OrderService
{
    /** Data pendukung dropdown pada formulir pesanan. */
    public function formData(): array
    {
        $produkMaster = MasterSize::aktif()->distinct()->orderBy('jenis_produk')->pluck('jenis_produk')->all();

        return [
            'materials' => MasterMaterial::aktif()->where('kategori_bahan', 'kain_utama')->orderBy('nama_bahan')->get(),
            'produkList' => collect(config('konveksi.model_pakaian'))->merge($produkMaster)->unique()->values()->all(),
            'warnaList' => config('konveksi.warna'),
            'varianList' => config('konveksi.varian'),
        ];
    }

    /** Nomor referensi unik: PO-2026-001 / MKL-2026-002. */
    public function generateKode(string $jenis): string
    {
        $prefix = $jenis === 'makloon' ? 'MKL' : 'PO';
        $awal = $prefix.'-'.now()->year.'-';

        $terakhir = Order::where('kode_order', 'like', $awal.'%')
            ->selectRaw('MAX(CAST(SUBSTRING(kode_order, ?) AS UNSIGNED)) as urut', [strlen($awal) + 1])
            ->value('urut');

        return $awal.str_pad((string) (((int) $terakhir) + 1), 3, '0', STR_PAD_LEFT);
    }

    /* ------------------------------------------------------------- Pesanan */

    public function buatPesanan(User $pembuat, int $customerId, array $atribut, array $ukuran,
        ?UploadedFile $file, ?string $link, ?string $catatan): Order
    {
        return DB::transaction(function () use ($pembuat, $customerId, $atribut, $ukuran, $file, $link, $catatan) {
            $order = Order::create($atribut + [
                'customer_id' => $customerId,
                'kode_order' => $this->generateKode($atribut['jenis_pesanan']),
                'status_order' => $atribut['jenis_pesanan'] === 'makloon' ? 'cek_file' : 'menunggu_desain',
                'status_pembayaran' => 'belum_bayar',
            ]);

            $this->sinkronUkuran($order, $ukuran);
            $this->tambahDesain(
                $order, $pembuat,
                $order->isPo() ? 'referensi_po' : 'file_produksi_makloon',
                $file, $link, $catatan
            );

            return $order->refresh();
        });
    }

    public function ubahPesanan(Order $order, array $atribut, array $ukuran): Order
    {
        if (! $order->bisaDiubah()) {
            throw ValidationException::withMessages([
                'order' => 'Pesanan sudah berstatus Deal sehingga rincian terkunci (read-only).',
            ]);
        }

        return DB::transaction(function () use ($order, $atribut, $ukuran) {
            // Jenis pesanan tidak boleh berubah karena menentukan jalur desain.
            unset($atribut['jenis_pesanan']);
            $order->update($atribut);
            $this->sinkronUkuran($order, $ukuran);

            return $order->refresh();
        });
    }

    /**
     * Ganti seluruh rincian ukuran. Dimensi standar Indonesia / US-EU diambil dari MASTER_SIZES
     * lalu disalin sebagai snapshot; ukuran Custom memakai dimensi input manual.
     */
    public function sinkronUkuran(Order $order, array $baris): void
    {
        $order->sizes()->delete();

        foreach ($baris as $i => $row) {
            if ($row['standar_ukuran'] === 'custom') {
                $master = null;
                $dimensi = [
                    'lingkar_dada' => $row['lingkar_dada'],
                    'panjang_baju' => $row['panjang_baju'],
                    'panjang_lengan' => $row['panjang_lengan'] ?? null,
                ];
            } else {
                $master = MasterSize::aktif()
                    ->where('jenis_produk', $order->jenis_produk)
                    ->where('standar_ukuran', MasterSize::STANDAR_MAP[$row['standar_ukuran']])
                    ->where('nama_ukuran', $row['ukuran'])
                    ->first();

                if (! $master) {
                    throw ValidationException::withMessages([
                        'sizes' => "Ukuran {$row['ukuran']} ({$row['standar_ukuran']}) untuk {$order->jenis_produk} belum tersedia di Standar Ukuran (baris ".($i + 1).').',
                    ]);
                }

                $dimensi = [
                    'lingkar_dada' => $master->lingkar_dada,
                    'panjang_baju' => $master->panjang_baju,
                    'panjang_lengan' => $master->panjang_lengan,
                ];
            }

            $order->sizes()->create($dimensi + [
                'master_size_id' => $master?->id,
                'standar_ukuran' => $row['standar_ukuran'],
                'ukuran' => $row['ukuran'],
                'varian' => $row['varian'] ?? null,
                'jumlah_awal' => $row['jumlah_awal'],
                'jumlah_akhir' => $row['jumlah_awal'],
                'harga_satuan' => 0,
                'subtotal' => 0,
            ]);
        }

        $this->hitungUlang($order);
    }

    /** Hitung ulang subtotal tiap ukuran, jumlah_total dan biaya_produksi, lalu status pembayaran. */
    public function hitungUlang(Order $order): Order
    {
        $sizes = $order->sizes()->get();

        foreach ($sizes as $size) {
            $subtotal = $size->hitungSubtotal();
            if ($size->subtotal !== $subtotal) {
                $size->update(['subtotal' => $subtotal]);
            }
        }

        $order->update([
            'jumlah_total' => $sizes->sum('jumlah_akhir'),
            'biaya_produksi' => round($sizes->sum(fn (OrderSize $s) => $s->hitungSubtotal()), 2),
        ]);

        return $this->segarkanStatusPembayaran($order);
    }

    /**
     * Status pembayaran dari total pembayaran valid:
     *  belum_bayar -> dp_sebagian -> dp_lunas (>= DP minimal) -> lunas (>= grand total)
     */
    public function segarkanStatusPembayaran(Order $order): Order
    {
        $valid = $order->totalPembayaranValid();
        $grand = $order->hitungGrandTotal();

        $status = match (true) {
            $valid <= 0 => 'belum_bayar',
            $grand > 0 && $valid >= $grand => 'lunas',
            $valid >= $order->hitungDPMinimal() => 'dp_lunas',
            default => 'dp_sebagian',
        };

        if ($order->status_pembayaran !== $status) {
            $order->update(['status_pembayaran' => $status]);
        }

        return $order;
    }

    /* -------------------------------------------------------------- Desain */

    /** Versi berurutan per jenis berkas (V1, V2, ...) tanpa menimpa file lama. */
    public function tambahDesain(Order $order, User $pengunggah, string $tipe, ?UploadedFile $file,
        ?string $link, ?string $catatan = null): OrderDesign
    {
        $versi = ((int) OrderDesign::where('order_id', $order->id)->where('tipe_file', $tipe)->max('versi')) + 1;

        if ($tipe !== 'referensi_po') {
            OrderDesign::where('order_id', $order->id)->where('tipe_file', $tipe)
                ->where('status_desain', 'menunggu_review')->update(['status_desain' => 'kedaluwarsa']);
        }

        return OrderDesign::create([
            'order_id' => $order->id,
            'uploaded_by' => $pengunggah->id,
            'tipe_file' => $tipe,
            'versi' => $versi,
            'file_url' => $file?->store("orders/{$order->id}/designs", 'public'),
            'link_eksternal' => $link ?: null,
            'catatan_revisi' => $catatan ?: null,
            'status_desain' => 'menunggu_review',
        ]);
    }

    /** PO Penuh: Admin mengunggah mockup V1, V2, ... */
    public function unggahMockup(Order $order, User $admin, ?UploadedFile $file, ?string $link): OrderDesign
    {
        $this->pastikan($order->isPo(), 'Mockup hanya untuk pesanan PO Penuh.');
        $this->pastikan(! $order->sudahAccDesain(), 'Desain sudah di-ACC dan terkunci.');
        $this->pastikan($file || $link, 'Unggah file mockup atau isi tautan.');

        $desain = $this->tambahDesain($order, $admin, 'mockup_po', $file, $link);
        $order->update(['status_order' => 'menunggu_desain']);

        return $desain;
    }

    /** Makloon: Pelanggan mengunggah perbaikan file produksi (V2, V3, ...). */
    public function unggahFileMakloon(Order $order, User $pengunggah, ?UploadedFile $file, ?string $link, ?string $catatan): OrderDesign
    {
        $this->pastikan(! $order->isPo(), 'Pesanan ini bukan Makloon.');
        $this->pastikan(! $order->sudahAccDesain(), 'File sudah di-ACC dan terkunci.');
        $this->pastikan($file || $link, 'Unggah file desain atau isi tautan.');

        $desain = $this->tambahDesain($order, $pengunggah, 'file_produksi_makloon', $file, $link, $catatan);
        $order->update(['status_order' => 'cek_file']);

        return $desain;
    }

    /** PO: Pelanggan minta revisi mockup. Makloon: Admin minta perbaikan file. */
    public function mintaRevisi(OrderDesign $desain, string $catatan): OrderDesign
    {
        $this->pastikan($desain->tipe_file !== 'referensi_po', 'Referensi pelanggan tidak dapat direvisi.');
        $this->pastikan($desain->status_desain === 'menunggu_review', 'Versi ini sudah diproses.');
        $this->pastikan(! $desain->order->sudahAccDesain(), 'Desain sudah di-ACC dan terkunci.');

        $desain->update(['status_desain' => 'minta_revisi', 'catatan_revisi' => $catatan]);
        $desain->order->update(['status_order' => 'revisi']);

        return $desain;
    }

    /** PO: Pelanggan menekan "ACC Desain Final". Makloon: Admin menekan "ACC File Layak". */
    public function accDesain(OrderDesign $desain): OrderDesign
    {
        $this->pastikan($desain->tipe_file !== 'referensi_po', 'Referensi pelanggan tidak dapat di-ACC.');
        $this->pastikan($desain->status_desain === 'menunggu_review', 'Hanya versi terbaru yang menunggu review yang dapat di-ACC.');
        $this->pastikan(! $desain->order->sudahAccDesain(), 'Desain sudah di-ACC sebelumnya.');

        $desain->update(['status_desain' => 'acc_final']);
        $desain->order->update(['status_order' => 'acc_desain']);

        return $desain;
    }

    /* --------------------------------------------------------- Appointment */

    /** Guard rule: penjadwalan hanya terbuka setelah desain ACC. */
    public function ajukanJadwal(Order $order, array $data, bool $olehAdmin): Appointment
    {
        $this->pastikan($order->sudahAccDesain(), 'Appointment baru dapat dijadwalkan setelah desain di-ACC.');
        $this->pastikan(! $order->sudahDeal(), 'Pesanan sudah Deal.');

        $appointment = Appointment::updateOrCreate(['order_id' => $order->id], [
            'tanggal_temu' => $data['tanggal_temu'],
            'jam_temu' => $data['jam_temu'],
            'metode_temu' => $data['metode_temu'],
            'status_appointment' => $olehAdmin ? 'dikonfirmasi' : 'menunggu_konfirmasi',
        ]);

        $order->update(['status_order' => 'appointment']);

        return $appointment;
    }

    public function konfirmasiJadwal(Order $order): Appointment
    {
        $appointment = $order->appointment;
        $this->pastikan($appointment && $appointment->status_appointment === 'menunggu_konfirmasi', 'Tidak ada jadwal yang menunggu konfirmasi.');
        $appointment->update(['status_appointment' => 'dikonfirmasi']);

        return $appointment;
    }

    public function mintaJadwalUlang(Order $order, ?string $catatan): Appointment
    {
        $appointment = $order->appointment;
        $this->pastikan($appointment && in_array($appointment->status_appointment, ['menunggu_konfirmasi', 'dikonfirmasi'], true), 'Jadwal tidak dapat diubah.');
        $appointment->update(['status_appointment' => 'reschedule', 'catatan_hasil_temu' => $catatan]);

        return $appointment;
    }

    /* ---------------------------------------------------------------- Deal */

    /**
     * Finalisasi kesepakatan: kunci harga satuan per ukuran, keputusan sample + biaya sample awal,
     * metode pengiriman dan tenggat. Setelah ini hak edit pelanggan terkunci.
     *
     * @param  array{harga: array<int,float|int|string>, butuh_sample: bool, biaya_sample_awal: float|int|string|null,
     *               metode_pengiriman: string, alamat_pengiriman: ?string, tanggal_tenggat: string, catatan_hasil_temu: ?string}  $data
     */
    public function simpanDeal(Order $order, array $data): Order
    {
        $appointment = $order->appointment;
        $this->pastikan($appointment && $appointment->status_appointment === 'dikonfirmasi', 'Deal hanya dapat disimpan setelah appointment dikonfirmasi.');
        $this->pastikan(! $order->sudahDeal(), 'Deal sudah disimpan.');

        return DB::transaction(function () use ($order, $appointment, $data) {
            foreach ($order->sizes as $size) {
                $harga = (float) ($data['harga'][$size->id] ?? 0);
                $size->update(['harga_satuan' => $harga, 'subtotal' => round($size->jumlah_akhir * $harga, 2)]);
            }

            $butuhSample = (bool) $data['butuh_sample'];
            $biayaSample = $butuhSample ? (float) ($data['biaya_sample_awal'] ?? 0) : 0.0;
            $diantar = $data['metode_pengiriman'] === 'diantar_kurir';

            $order->update([
                'butuh_sample' => $butuhSample,
                'biaya_sample_awal' => $biayaSample,
                'biaya_sample' => $biayaSample,
                'biaya_ongkir' => 0,
                'metode_pengiriman' => $data['metode_pengiriman'],
                'alamat_pengiriman' => $diantar ? ($data['alamat_pengiriman'] ?? null) : null,
                'tanggal_tenggat' => $data['tanggal_tenggat'],
            ]);

            $appointment->update([
                'catatan_hasil_temu' => $data['catatan_hasil_temu'] ?? null,
                'status_appointment' => 'selesai',
            ]);

            return $this->hitungUlang($order->refresh());
        });
    }

    /* ------------------------------------------------------ Bahan baku */

    /** Salin bahan utama pilihan pelanggan ke ORDER_MATERIALS (dipanggil saat DP pertama kali valid). */
    public function salinBahanUtama(Order $order): void
    {
        if ($order->materials()->where('kategori_bahan', 'kain_utama')->exists()) {
            return;
        }

        $master = $order->preferensiMaterial;
        $merek = $order->preferensi_merek_bahan;
        if ($merek === 'Rekomendasi Konveksi') {
            $merek = $master?->merek_default;
        }

        // Makloon: bahan umumnya dari pelanggan (dapat diubah Admin). PO Penuh: belanja konveksi.
        $sumber = $order->isPo() ? 'belanja_konveksi' : 'bawaan_pelanggan';

        $order->materials()->create([
            'material_id' => $order->preferensi_material_id,
            'nama_bahan' => $order->preferensi_nama_bahan ?: $order->jenis_produk,
            'merek_bahan' => $merek,
            'kategori_bahan' => 'kain_utama',
            'jumlah_kebutuhan' => 'Belum diisi',
            'sumber_bahan' => $sumber,
            'status_pengadaan' => $sumber === 'belanja_konveksi' ? 'perlu_dibeli' : 'diterima_dari_pelanggan',
        ]);
    }

    /* ----------------------------------------------------------- Pembayaran */

    /**
     * Catat pembayaran. Dari pelanggan => menunggu_cek; dari Admin (mis. tunai) => langsung valid.
     * Guard: DP setelah Deal; termin tambahan setelah DP lunas; pelunasan setelah QC.
     */
    public function catatPembayaran(Order $order, array $data, ?UploadedFile $bukti, bool $olehAdmin): Payment
    {
        $jenis = $data['jenis_pembayaran'];
        $nominal = round((float) $data['nominal_bayar'], 2);

        $this->pastikan($order->sudahDeal(), 'Pembayaran baru dapat dicatat setelah Deal.');
        $this->pastikan(! in_array($order->status_order, ['selesai', 'batal'], true), 'Pesanan sudah ditutup.');

        match ($jenis) {
            'dp' => $this->pastikan(! $order->sudahDpLunas(), 'DP sudah terverifikasi lunas.'),
            'termin_tambahan' => $this->pastikan($order->sudahDpLunas(), 'Termin tambahan hanya setelah DP lunas.'),
            'pelunasan' => $this->pastikan($order->sudahQc(), 'Pelunasan dibuka setelah Quality Control selesai.'),
            default => $this->pastikan(false, 'Jenis pembayaran tidak dikenal.'),
        };

        $batas = round($order->hitungGrandTotal() - $order->totalPembayaranValid() - $order->totalPembayaranMenunggu(), 2);
        $this->pastikan($batas > 0, 'Tagihan sudah terpenuhi oleh pembayaran yang tercatat.');
        $this->pastikan($nominal <= $batas, 'Nominal melebihi sisa tagihan ('.\App\Support\Format::rupiah($batas).').');

        $payment = $order->payments()->create([
            'jenis_pembayaran' => $jenis,
            'nominal_bayar' => $nominal,
            'metode_bayar' => $data['metode_bayar'],
            'bukti_transfer' => $bukti?->store("orders/{$order->id}/payments", 'public'),
            'tanggal_bayar' => now(),
            'status_verifikasi' => $olehAdmin ? 'valid' : 'menunggu_cek',
        ]);

        if ($olehAdmin) {
            $this->setelahPembayaranValid($order);
        }

        return $payment;
    }

    public function verifikasiPembayaran(Payment $payment, string $status): Payment
    {
        $this->pastikan($payment->status_verifikasi === 'menunggu_cek', 'Pembayaran ini sudah diverifikasi.');
        $this->pastikan(in_array($status, ['valid', 'ditolak'], true), 'Status verifikasi tidak valid.');

        $payment->update(['status_verifikasi' => $status]);

        if ($status === 'valid') {
            $this->setelahPembayaranValid($payment->order);
        }

        return $payment;
    }

    /** Kunci tahap awal: DP valid => salin bahan utama dan buka sample / produksi. */
    protected function setelahPembayaranValid(Order $order): void
    {
        $sebelum = $order->status_pembayaran;
        $this->segarkanStatusPembayaran($order);

        if (in_array($sebelum, ['belum_bayar', 'dp_sebagian'], true)
            && $order->sudahDpLunas()
            && $order->status_order === 'appointment'
            && $order->sudahDeal()) {
            $this->salinBahanUtama($order);
            $order->update(['status_order' => $order->butuh_sample ? 'pembuatan_sample' : 'proses_produksi']);
        }
    }

    protected function pastikan(mixed $kondisi, string $pesan): void
    {
        if (! $kondisi) {
            throw ValidationException::withMessages(['aksi' => $pesan]);
        }
    }
}