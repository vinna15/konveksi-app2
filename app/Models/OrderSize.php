<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderSize extends Model
{
    public const STANDAR_LABEL = [
        'indo' => 'Indonesia',
        'luar_negeri' => 'US / EU',
        'custom' => 'Custom',
    ];

    protected $fillable = [
        'order_id', 'master_size_id', 'standar_ukuran', 'ukuran', 'varian',
        'lingkar_dada', 'panjang_baju', 'panjang_lengan',
        'jumlah_awal', 'jumlah_akhir', 'harga_satuan', 'subtotal',
    ];

    protected function casts(): array
    {
        return [
            'lingkar_dada' => 'float',
            'panjang_baju' => 'float',
            'panjang_lengan' => 'float',
            'jumlah_awal' => 'integer',
            'jumlah_akhir' => 'integer',
            'harga_satuan' => 'float',
            'subtotal' => 'float',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function masterSize(): BelongsTo
    {
        return $this->belongsTo(MasterSize::class);
    }

    public function standarLabel(): string
    {
        return self::STANDAR_LABEL[$this->standar_ukuran] ?? $this->standar_ukuran;
    }

    /** subtotal = jumlah_akhir x harga_satuan */
    public function hitungSubtotal(): float
    {
        return round($this->jumlah_akhir * $this->harga_satuan, 2);
    }

    /** Jumlah produk yang hilang akibat penyesuaian bahan rusak. */
    public function selisihKuantitas(): int
    {
        return $this->jumlah_awal - $this->jumlah_akhir;
    }
}