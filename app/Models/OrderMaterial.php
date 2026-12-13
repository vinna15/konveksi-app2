<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class OrderMaterial extends Model
{
    public const STATUS_LABEL = [
        'perlu_dibeli' => 'Perlu Dibeli',
        'sudah_dibeli' => 'Sudah Dibeli',
        'diterima_dari_pelanggan' => 'Diterima dari Pelanggan',
        'bahan_rusak' => 'Bahan Rusak',
    ];

    public const SUMBER_LABEL = [
        'belanja_konveksi' => 'Belanja Konveksi',
        'bawaan_pelanggan' => 'Bawaan Pelanggan',
    ];

    protected $fillable = [
        'order_id', 'material_id', 'nama_bahan', 'merek_bahan', 'kategori_bahan',
        'jumlah_kebutuhan', 'sumber_bahan', 'biaya_belanja', 'foto_nota',
        'jumlah_rusak', 'foto_kerusakan', 'catatan_kerusakan', 'status_pengadaan',
    ];

    protected function casts(): array
    {
        return ['biaya_belanja' => 'float'];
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

    public function rusak(): bool
    {
        return $this->status_pengadaan === 'bahan_rusak';
    }
}