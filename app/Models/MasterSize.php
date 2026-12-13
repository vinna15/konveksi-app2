<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class MasterSize extends Model
{
    protected $fillable = [
        'jenis_produk', 'standar_ukuran', 'nama_ukuran',
        'lingkar_dada', 'panjang_baju', 'panjang_lengan', 'status_aktif',
    ];

    protected function casts(): array
    {
        return [
            'lingkar_dada' => 'float',
            'panjang_baju' => 'float',
            'panjang_lengan' => 'float',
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

    public function standarLabel(): string
    {
        return self::STANDAR_LABEL[$this->standar_ukuran] ?? $this->standar_ukuran;
    }
}