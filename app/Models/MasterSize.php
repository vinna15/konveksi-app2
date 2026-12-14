<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class MasterSize extends Model
{
    protected $fillable = [
        'kategori_produk', 'jenis_produk', 'standar_ukuran', 'nama_ukuran',
        'lingkar_dada', 'panjang_baju', 'panjang_lengan',
        'lingkar_pinggang', 'lingkar_pinggul', 'panjang_bawahan', 'status_aktif',
    ];

    /** Seluruh kolom dimensi yang dikenal (cm). */
    public const KOLOM_DIMENSI = [
        'lingkar_dada', 'panjang_baju', 'panjang_lengan',
        'lingkar_pinggang', 'lingkar_pinggul', 'panjang_bawahan',
    ];

    protected function casts(): array
    {
        return [
            'lingkar_dada' => 'float',
            'panjang_baju' => 'float',
            'panjang_lengan' => 'float',
            'lingkar_pinggang' => 'float',
            'lingkar_pinggul' => 'float',
            'panjang_bawahan' => 'float',
            'status_aktif' => 'boolean',
        ];
    }

    /**
     * Pemetaan enum ORDER_SIZES (indo / luar_negeri) ke enum MASTER_SIZES (indonesia / us_eu).
     * Dokumen perancangan memakai dua penamaan berbeda, sehingga perlu dijembatani di sini.
     */
    public const STANDAR_MAP = [
        'indo' => 'indonesia',
        'luar_negeri' => 'us_eu',
    ];

    public const STANDAR_LABEL = [
        'indonesia' => 'Indonesia',
        'us_eu' => 'US / EU',
    ];

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status_aktif', true);
    }

    public function kategoriLabel(): string
    {
        return config('konveksi.kategori_produk')[$this->kategori_produk] ?? $this->kategori_produk;
    }

    /** Dimensi yang relevan untuk kategori ini: [kolom => nilai]. */
    public function dimensi(): array
    {
        return collect(config('konveksi.dimensi')[$this->kategori_produk] ?? [])
            ->map(fn ($meta, $kolom) => $this->{$kolom})->all();
    }

    /** BR-24: data master tidak boleh dihapus bila sudah dipakai pesanan. */
    public function dipakai(): bool
    {
        return OrderSize::where('master_size_id', $this->id)->exists();
    }

    public function standarLabel(): string
    {
        return self::STANDAR_LABEL[$this->standar_ukuran] ?? $this->standar_ukuran;
    }
}