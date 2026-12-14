<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class OrderMaterial extends Model
{
    public const STATUS_LABEL = [
        'perlu_dibeli' => 'Perlu Dibeli',
        'dibeli_sebagian' => 'Dibeli Sebagian',
        'terpenuhi' => 'Terpenuhi',
        'diterima_dari_pelanggan' => 'Diterima dari Pelanggan',
    ];

    public const SUMBER_LABEL = [
        'belanja_konveksi' => 'Belanja Konveksi',
        'bawaan_pelanggan' => 'Bawaan Pelanggan',
    ];

    protected $fillable = [
        'order_id', 'material_id', 'nama_bahan', 'merek_bahan', 'kategori_bahan',
        'jumlah_kebutuhan', 'satuan', 'jumlah_dibeli', 'sumber_bahan', 'biaya_belanja', 'foto_nota',
        'jumlah_rusak', 'foto_kerusakan', 'catatan_kerusakan', 'status_pengadaan',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_kebutuhan' => 'float',
            'jumlah_dibeli' => 'float',
            'jumlah_rusak' => 'float',
            'biaya_belanja' => 'float',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function masterMaterial(): BelongsTo
    {
        return $this->belongsTo(MasterMaterial::class, 'material_id');
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABEL[$this->status_pengadaan] ?? $this->status_pengadaan;
    }

    public function sumberLabel(): string
    {
        return self::SUMBER_LABEL[$this->sumber_bahan] ?? $this->sumber_bahan;
    }

    public function kategoriLabel(): string
    {
        return config('konveksi.kategori_bahan')[$this->kategori_bahan] ?? $this->kategori_bahan;
    }

    public function fotoNotaUrl(): ?string
    {
        return $this->foto_nota ? Storage::disk('public')->url($this->foto_nota) : null;
    }

    public function fotoKerusakanUrl(): ?string
    {
        return $this->foto_kerusakan ? Storage::disk('public')->url($this->foto_kerusakan) : null;
    }

    /** Sisa yang masih harus dibeli = kebutuhan - sudah dibeli (PRD 3.4). */
    public function sisaBeli(): float
    {
        if ($this->sumber_bahan !== 'belanja_konveksi') {
            return 0.0;
        }

        return max(0.0, round($this->jumlah_kebutuhan - $this->jumlah_dibeli, 2));
    }

    /** Kerusakan terdokumentasi bila ada jumlah rusak (foto + penyebab diwajibkan saat input). */
    public function rusak(): bool
    {
        return $this->jumlah_rusak > 0;
    }

    /** Status pengadaan mengikuti jumlah dibeli terhadap kebutuhan. */
    public function segarkanStatus(): void
    {
        if ($this->sumber_bahan === 'bawaan_pelanggan') {
            $status = 'diterima_dari_pelanggan';
        } elseif ($this->jumlah_dibeli <= 0) {
            $status = 'perlu_dibeli';
        } elseif ($this->jumlah_dibeli < $this->jumlah_kebutuhan) {
            $status = 'dibeli_sebagian';
        } else {
            $status = 'terpenuhi';
        }

        if ($this->status_pengadaan !== $status) {
            $this->update(['status_pengadaan' => $status]);
        }
    }
}