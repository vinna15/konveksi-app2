<?php

namespace App\Services;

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
 * Logika bisnis pesanan: pembuatan, multi-ukuran per kategori produk, versioning desain,
 * Deal (dicatat langsung Admin), serta perhitungan DP/pelunasan.
 */
class OrderService
{
    /** Data pendukung dropdown pada formulir pesanan. */
    public function formData(): array
    {
        $dariMaster = MasterSize::aktif()->get(['kategori_produk', 'jenis_produk'])
            ->groupBy('kategori_produk')->map(fn ($g) => $g->pluck('jenis_produk')->unique()->values()->all());

        $modelPerKategori = [];
        foreach (config('konveksi.kategori_produk') as $kode => $label) {
            $modelPerKategori[$kode] = collect(config('konveksi.model_pakaian')[$kode] ?? [])
                ->merge($dariMaster[$kode] ?? [])->unique()->values()->all();
        }

        return [
            'materials' => MasterMaterial::aktif()->where('kategori_bahan', 'kain_utama')->orderBy('nama_bahan')->get(),
            'kategoriList' => config('konveksi.kategori_produk'),
            'dimensiConfig' => config('konveksi.dimensi'),
            'modelPerKategori' => $modelPerKategori,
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
     * Ganti seluruh rincian ukuran. Setiap baris punya kategori produk + model pakaian sendiri
     * (Setelan = baris Atasan dan baris Bawahan dalam satu pesanan). Dimensi standar diambil dari
     * MASTER_SIZES lalu disalin sebagai snapshot; ukuran Custom memakai dimensi input manual.
     */
    public function sinkronUkuran(Order $order, array $baris): void
    {
        $order->sizes()->delete();

        foreach ($baris as $i => $row) {
            $kategori = $row['kategori_produk'];
            $kolom = array_keys(config('konveksi.dimensi')[$kategori] ?? []);

            if ($row['standar_ukuran'] === 'custom') {
                $master = null;
                $dimensi = collect($kolom)->mapWithKeys(fn ($k) => [$k => $row[$k] ?? null])->all();
            } else {
                $master = MasterSize::aktif()
                    ->where('kategori_produk', $kategori)
                    ->where('jenis_produk', $row['model_pakaian'])
                    ->where('standar_ukuran', MasterSize::STANDAR_MAP[$row['standar_ukuran']])
                    ->where('nama_ukuran', $row['ukuran'])
                    ->first();

                if (! $master) {
                    throw ValidationException::withMessages([
                        'sizes' => "Ukuran {$row['ukuran']} ({$row['standar_ukuran']}) untuk {$row['model_pakaian']} belum tersedia di Standar Ukuran (baris ".($i + 1).').',
                    ]);
                }

                $dimensi = collect($kolom)->mapWithKeys(fn ($k) => [$k => $master->{$k}])->all();
            }

            $order->sizes()->create($dimensi + [
                'master_size_id' => $master?->id,
                'kategori_produk' => $kategori,
                'model_pakaian' => $row['model_pakaian'],
                'standar_ukuran' => $row['standar_ukuran'],
                'ukuran' => $row['ukuran'],
                'varian' => $row['varian'] ?? null,
                'jumlah_awal' => $row['jumlah_awal'],
                'jumlah_akhir' => $row['jumlah_awal'],
                'harga_satuan' => 0,
                'subtotal' => 0,
            ]);
        }

        // jenis_produk = ringkasan model pakaian dari seluruh baris
        $order->update(['jenis_produk' => collect($baris)->pluck('model_pakaian')->unique()->implode(' + ')]);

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
     *  belum_bayar -> dp_sebagian -> dp_terpenuhi (>= DP minimal) -> lunas (>= grand total)
     */
    public function segarkanStatusPembayaran(Order $order): Order
    {
        $valid = $order->totalPembayaranValid();
        $grand = $order->hitungGrandTotal();

        $status = match (true) {
            $valid <= 0 => 'belum_bayar',
            $grand > 0 && $valid >= $grand => 'lunas',
            $valid >= $order->hitungDPMinimal() => 'dp_terpenuhi',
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
                ->whereIn('status_desain', ['menunggu_review', 'layak_teknis'])->update(['status_desain' => 'kedaluwarsa']);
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

    /** PO Penuh: Admin mengunggah mockup V1, V2, ... Admin tidak mengubah desain milik pelanggan. */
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

    /**
     * Makloon (Admin): menyatakan file LAYAK TEKNIS. Ini bukan ACC final; keputusan akhir
     * tetap pada pelanggan (PRD 3.3, AC33).
     */
    public function tandaiLayakTeknis(OrderDesign $desain): OrderDesign
    {
        $this->pastikan($desain->tipe_file === 'file_produksi_makloon', 'Penilaian layak teknis hanya untuk file Makloon.');
        $this->pastikan($desain->status_desain === 'menunggu_review', 'Hanya versi yang menunggu pengecekan yang dapat dinilai.');
        $this->pastikan(! $desain->order->sudahAccDesain(), 'Desain sudah di-ACC sebelumnya.');

        $desain->update(['status_desain' => 'layak_teknis']);
        $desain->order->update(['status_order' => 'layak_teknis']);

        return $desain;
    }

    /**
     * ACC final oleh PELANGGAN. PO: atas mockup Admin (menunggu_review).
     * Makloon: hanya setelah Admin menyatakan layak teknis.
     */
    public function accDesain(OrderDesign $desain): OrderDesign
    {
        $this->pastikan($desain->tipe_file !== 'referensi_po', 'Referensi pelanggan tidak dapat di-ACC.');
        $this->pastikan(! $desain->order->sudahAccDesain(), 'Desain sudah di-ACC sebelumnya.');

        $syarat = $desain->tipe_file === 'file_produksi_makloon' ? 'layak_teknis' : 'menunggu_review';
        $this->pastikan($desain->status_desain === $syarat, $desain->tipe_file === 'file_produksi_makloon'
            ? 'File Makloon belum dinyatakan layak teknis oleh Admin.'
            : 'Hanya versi terbaru yang menunggu review yang dapat di-ACC.');

        $desain->update(['status_desain' => 'acc_final']);
        $desain->order->update(['status_order' => 'acc_desain']);

        return $desain;
    }

    /* ---------------------------------------------------------------- Deal */

    /**
     * Admin mencatat Deal langsung (tanpa appointment). Syarat: desain sudah ACC final.
     * Mengunci harga satuan per ukuran, keputusan sample + biaya sample awal, metode pengiriman
     * dan tenggat. Setelah ini spesifikasi pelanggan read-only.
     *
     * @param  array{harga: array<int,float|int|string>, butuh_sample: bool, biaya_sample_awal: float|int|string|null,
     *               metode_pengiriman: string, alamat_pengiriman: ?string, tanggal_tenggat: string, catatan_deal: ?string}  $data
     */
    public function simpanDeal(Order $order, array $data): Order
    {
        $this->pastikan($order->sudahAccDesain(), 'Deal hanya dapat dicatat setelah desain di-ACC pelanggan.');
        $this->pastikan(! $order->sudahDeal(), 'Deal sudah dicatat.');
        $this->pastikan(! in_array($order->status_order, ['selesai', 'batal'], true), 'Pesanan sudah ditutup.');

        return DB::transaction(function () use ($order, $data) {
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
                'catatan_deal' => $data['catatan_deal'] ?? null,
                'tanggal_deal' => now(),
                'status_order' => 'deal',
            ]);

            return $this->hitungUlang($order->refresh());
        });
    }

    /* ----------------------------------------------------------- Pembayaran */

    /**
     * Catat pembayaran. Dari pelanggan => menunggu_cek; dari Admin (mis. tunai) => langsung valid.
     * Guard: DP setelah Deal; termin tambahan setelah DP terpenuhi; pelunasan setelah QC.
     * Pelanggan hanya membayar via transfer; tunai dicatat Admin.
     */
    public function catatPembayaran(Order $order, array $data, ?UploadedFile $bukti, bool $olehAdmin): Payment
    {
        $jenis = $data['jenis_pembayaran'];
        $nominal = round((float) $data['nominal_bayar'], 2);
        $this->pastikan($olehAdmin || $data['metode_bayar'] === 'transfer_bank', 'Pelanggan hanya dapat membayar via transfer bank; pembayaran tunai dicatat Admin.');

        $this->pastikan($order->sudahDeal(), 'Pembayaran baru dapat dicatat setelah Deal.');
        $this->pastikan(! in_array($order->status_order, ['selesai', 'batal'], true), 'Pesanan sudah ditutup.');

        match ($jenis) {
            'dp' => $this->pastikan(! $order->sudahDpTerpenuhi(), 'DP sudah terpenuhi.'),
            'termin_tambahan' => $this->pastikan($order->sudahDpTerpenuhi(), 'Termin tambahan hanya setelah DP terpenuhi.'),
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

    /** DP terpenuhi => buka pembuatan sample / produksi dan input kebutuhan bahan (BR-13). */
    protected function setelahPembayaranValid(Order $order): void
    {
        $sebelum = $order->status_pembayaran;
        $this->segarkanStatusPembayaran($order);

        if (in_array($sebelum, ['belum_bayar', 'dp_sebagian'], true)
            && $order->sudahDpTerpenuhi()
            && $order->status_order === 'deal'
            && $order->sudahDeal()) {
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