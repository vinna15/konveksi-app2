<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

    public const STATUS_LABEL = [
        'menunggu_desain' => 'Proses Desain',
        'cek_file' => 'Cek File',
        'revisi' => 'Revisi Desain',
        'layak_teknis' => 'File Layak Teknis',
        'acc_desain' => 'Desain ACC',
        'deal' => 'Deal',
        'pembuatan_sample' => 'Pembuatan Sample',
        'proses_produksi' => 'Proses Produksi',
        'dikirim' => 'Dikirim',
        'selesai' => 'Selesai',
        'batal' => 'Batal',
    ];

    public const PAYMENT_LABEL = [
        'belum_bayar' => 'Belum Bayar',
        'dp_sebagian' => 'DP Sebagian',
        'dp_terpenuhi' => 'DP Terpenuhi',
        'lunas' => 'Lunas',
    ];

    public const JENIS_LABEL = [
        'po_penuh' => 'PO Penuh',
        'makloon' => 'Makloon',
    ];

    protected $fillable = [
        'customer_id', 'preferensi_material_id', 'kode_order', 'jenis_pesanan', 'jenis_produk',
        'warna_utama', 'warna_kombinasi', 'preferensi_nama_bahan', 'preferensi_merek_bahan',
        'jumlah_total', 'butuh_sample', 'jumlah_revisi_sample',
        'biaya_produksi', 'biaya_sample_awal', 'biaya_sample', 'biaya_ongkir',
        'metode_pengiriman', 'alamat_pengiriman', 'info_resi_kurir',
        'status_pembayaran', 'status_order', 'tanggal_tenggat',
        'tanggal_deal', 'catatan_deal', 'kerusakan_dinotifikasi_at',
        'ekspedisi', 'bukti_serah_terima', 'tanggal_serah_terima', 'tanggal_diterima',
    ];

    protected function casts(): array
    {
        return [
            'butuh_sample' => 'boolean',
            'jumlah_total' => 'integer',
            'jumlah_revisi_sample' => 'integer',
            'biaya_produksi' => 'float',
            'biaya_sample_awal' => 'float',
            'biaya_sample' => 'float',
            'biaya_ongkir' => 'float',
            'tanggal_tenggat' => 'date',
            'tanggal_deal' => 'datetime',
            'kerusakan_dinotifikasi_at' => 'datetime',
            'tanggal_serah_terima' => 'datetime',
            'tanggal_diterima' => 'datetime',
        ];
    }

    /* ---------------------------------------------------------------- Relasi */

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function preferensiMaterial(): BelongsTo
    {
        return $this->belongsTo(MasterMaterial::class, 'preferensi_material_id');
    }

    public function sizes(): HasMany
    {
        return $this->hasMany(OrderSize::class)->orderBy('id');
    }

    public function designs(): HasMany
    {
        return $this->hasMany(OrderDesign::class)->orderBy('tipe_file')->orderBy('versi');
    }

    public function materials(): HasMany
    {
        return $this->hasMany(OrderMaterial::class)->orderBy('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderBy('tanggal_bayar');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(ProductionLog::class)->orderBy('id');
    }

    /* ----------------------------------------------------------------- Scope */

    public function scopeAktif(Builder $query): Builder
    {
        return $query->whereNotIn('status_order', ['selesai', 'batal']);
    }

    public function scopeSudahDp(Builder $query): Builder
    {
        return $query->whereIn('status_pembayaran', ['dp_terpenuhi', 'lunas']);
    }

    /* ---------------------------------------------------------------- Status */

    public function isPo(): bool
    {
        return $this->jenis_pesanan === 'po_penuh';
    }

    public function jenisLabel(): string
    {
        return self::JENIS_LABEL[$this->jenis_pesanan] ?? $this->jenis_pesanan;
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABEL[$this->status_order] ?? $this->status_order;
    }

    public function paymentLabel(): string
    {
        return self::PAYMENT_LABEL[$this->status_pembayaran] ?? $this->status_pembayaran;
    }

    /** Deal dicatat langsung oleh Admin (PRD FR-05); ditandai oleh tanggal_deal. */
    public function sudahDeal(): bool
    {
        return $this->tanggal_deal !== null;
    }

    /** Guard rule pra-Deal: spesifikasi pelanggan hanya dapat diubah selama belum Deal (read-only sesudahnya). */
    public function bisaDiubah(): bool
    {
        return ! $this->sudahDeal() && ! in_array($this->status_order, ['selesai', 'batal', 'dikirim'], true);
    }

    public function sudahDpTerpenuhi(): bool
    {
        return in_array($this->status_pembayaran, ['dp_terpenuhi', 'lunas'], true);
    }

    /** BR-13: kebutuhan bahan baku baru boleh dicatat setelah Deal dan DP terpenuhi. */
    public function bolehInputBahan(): bool
    {
        return $this->sudahDeal() && $this->sudahDpTerpenuhi();
    }

    /** Ringkasan model pakaian dari seluruh baris ukuran, mis. "Kaos Polo + Celana Panjang". */
    public function ringkasanProduk(): string
    {
        return $this->sizes->pluck('model_pakaian')->unique()->implode(' + ') ?: $this->jenis_produk;
    }

    /** BR-19: pelanggan baru melihat kerusakan setelah dokumentasi, penyesuaian & tagihan selesai. */
    public function kerusakanTerlihatPelanggan(): bool
    {
        return $this->kerusakan_dinotifikasi_at !== null;
    }

    public function adaKerusakan(): bool
    {
        return $this->materials->contains(fn ($m) => $m->jumlah_rusak > 0);
    }

    public function desainFinal(): ?OrderDesign
    {
        return $this->designs->where('status_desain', 'acc_final')->sortByDesc('versi')->first();
    }

    public function sudahAccDesain(): bool
    {
        return $this->designs->contains('status_desain', 'acc_final');
    }

    public function deadlineDekat(): bool
    {
        if (! $this->tanggal_tenggat || in_array($this->status_order, ['selesai', 'batal'], true)) {
            return false;
        }

        return $this->tanggal_tenggat->lte(now()->addDays(config('konveksi.tenggat_dekat_hari'))->endOfDay());
    }

    /* ----------------------------------------------------------- Perhitungan */

    public function hitungGrandTotal(): float
    {
        return round($this->biaya_produksi + $this->biaya_sample + $this->biaya_ongkir, 2);
    }

    public function hitungDPMinimal(): float
    {
        return round($this->biaya_produksi * config('konveksi.dp_persen') / 100 + $this->biaya_sample_awal, 2);
    }

    public function totalPembayaranValid(): float
    {
        // reorder() menghapus ORDER BY bawaan relasi agar agregat aman di MySQL (ONLY_FULL_GROUP_BY).
        return round((float) $this->payments()->reorder()->where('status_verifikasi', 'valid')->sum('nominal_bayar'), 2);
    }

    public function totalPembayaranMenunggu(): float
    {
        return round((float) $this->payments()->reorder()->where('status_verifikasi', 'menunggu_cek')->sum('nominal_bayar'), 2);
    }

    /** Bisa bernilai negatif bila pelanggan kelebihan bayar (mis. jumlah produk dikurangi karena bahan rusak). */
    public function sisaPelunasan(): float
    {
        return round($this->hitungGrandTotal() - $this->totalPembayaranValid(), 2);
    }

    /* ----------------------------------------------------------- Log / Sample */

    public function logTahapan(string $tahapan): ?ProductionLog
    {
        return $this->logs->where('tahapan', $tahapan)->last();
    }

    /** QC dapat diulang (QC ulang) selama masih ada barang perbaikan; yang berlaku adalah QC terakhir. */
    public function logQcTerakhir(): ?ProductionLog
    {
        return $this->logTahapan('qc');
    }

    public function sudahQc(): bool
    {
        return $this->logQcTerakhir() !== null;
    }

    public function perbaikanTersisa(): int
    {
        return (int) ($this->logQcTerakhir()?->jumlah_perbaikan ?? 0);
    }

    /** BR-22: serah terima / pengiriman hanya bila Lunas dan tidak ada barang perbaikan. */
    public function siapSerahTerima(): bool
    {
        return $this->status_order === 'proses_produksi'
            && $this->sudahQc()
            && $this->perbaikanTersisa() === 0
            && $this->status_pembayaran === 'lunas';
    }

    /** Log sample terakhir (pembuatan / revisi / acc). */
    public function logSampleTerakhir(): ?ProductionLog
    {
        return $this->logs->whereIn('tahapan', ['pembuatan_sample', 'revisi_sample', 'acc_sample'])->last();
    }

    /** Sample menunggu keputusan pelanggan bila log terakhir adalah unggahan sample. */
    public function sampleMenungguReview(): bool
    {
        return $this->status_order === 'pembuatan_sample'
            && $this->logSampleTerakhir()?->tahapan === 'pembuatan_sample';
    }

    /** Jumlah revisi yang sudah melewati kuota gratis (berbayar). */
    public function jumlahRevisiBerbayar(): int
    {
        $total = $this->logs->where('tahapan', 'revisi_sample')->count();

        return max(0, $total - config('konveksi.kuota_revisi_sample_gratis'));
    }

    public function sisaKuotaRevisiGratis(): int
    {
        return max(0, config('konveksi.kuota_revisi_sample_gratis') - $this->jumlah_revisi_sample);
    }

    /** Penanda pada keterangan log revisi: biaya tambahan sample untuk revisi tersebut sudah dicatat. */
    public const PENANDA_BIAYA_SAMPLE = '[Biaya tambahan sample dicatat';

    /** Admin perlu menginput biaya tambahan sample: revisi terakhir berbayar dan biayanya belum dicatat. */
    public function butuhBiayaTambahanSample(): bool
    {
        $log = $this->logSampleTerakhir();

        return $this->status_order === 'pembuatan_sample'
            && $log?->tahapan === 'revisi_sample'
            && $this->jumlahRevisiBerbayar() > 0
            && ! str_contains((string) $log->keterangan, self::PENANDA_BIAYA_SAMPLE);
    }

    /* -------------------------------------------------------------- Timeline */

    /** @return array<int, array{label:string, done:bool, detail:?string}> */
    public function timeline(): array
    {
        $this->loadMissing(['designs', 'logs']);

        $steps = [
            ['label' => 'Pesanan dibuat', 'done' => true, 'detail' => $this->created_at?->translatedFormat('d M Y')],
            ['label' => 'Desain di-ACC', 'done' => $this->sudahAccDesain(), 'detail' => null],
            ['label' => 'Deal disepakati', 'done' => $this->sudahDeal(),
                'detail' => $this->tanggal_tenggat ? 'Tenggat '.$this->tanggal_tenggat->translatedFormat('d M Y') : null],
            ['label' => 'DP terpenuhi', 'done' => $this->sudahDpTerpenuhi(), 'detail' => null],
        ];

        if ($this->butuh_sample) {
            $steps[] = ['label' => 'Sample di-ACC', 'done' => $this->logTahapan('acc_sample') !== null,
                'detail' => $this->jumlah_revisi_sample ? $this->jumlah_revisi_sample.'x revisi' : null];
        }

        $tahap = $this->logs->whereIn('tahapan', ['potong', 'sablon_bordir', 'jahit'])->last();
        $steps[] = ['label' => 'Produksi (potong, sablon/bordir, jahit)', 'done' => $this->logTahapan('jahit') !== null,
            'detail' => $tahap ? (config('konveksi.tahapan')[$tahap->tahapan] ?? null) : null];
        $steps[] = ['label' => 'Quality Control', 'done' => $this->sudahQc(), 'detail' => null];
        $steps[] = ['label' => 'Pelunasan', 'done' => $this->status_pembayaran === 'lunas', 'detail' => null];
        if ($this->metode_pengiriman === 'diantar_kurir') {
            $steps[] = ['label' => 'Dikirim', 'done' => in_array($this->status_order, ['dikirim', 'selesai'], true),
                'detail' => $this->info_resi_kurir];
            $steps[] = ['label' => 'Diterima pelanggan', 'done' => $this->status_order === 'selesai', 'detail' => null];
        } else {
            $steps[] = ['label' => 'Diambil', 'done' => $this->status_order === 'selesai', 'detail' => null];
        }

        return $steps;
    }
}