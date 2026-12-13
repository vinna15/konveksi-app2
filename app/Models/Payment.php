<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Payment extends Model
{
    public const JENIS_LABEL = [
        'dp' => 'DP',
        'termin_tambahan' => 'Termin Tambahan',
        'pelunasan' => 'Pelunasan',
    ];

    public const METODE_LABEL = [
        'transfer_bank' => 'Transfer Bank',
        'tunai' => 'Tunai',
        'qris' => 'QRIS',
    ];

    public const STATUS_LABEL = [
        'menunggu_cek' => 'Menunggu Cek',
        'valid' => 'Valid',
        'ditolak' => 'Ditolak',
    ];

    protected $fillable = [
        'order_id', 'jenis_pembayaran', 'nominal_bayar', 'metode_bayar',
        'bukti_transfer', 'tanggal_bayar', 'status_verifikasi',
    ];

    protected function casts(): array
    {
        return [
            'nominal_bayar' => 'float',
            'tanggal_bayar' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function buktiUrl(): ?string
    {
        return $this->bukti_transfer ? Storage::disk('public')->url($this->bukti_transfer) : null;
    }

    public function jenisLabel(): string
    {
        return self::JENIS_LABEL[$this->jenis_pembayaran] ?? $this->jenis_pembayaran;
    }

    public function metodeLabel(): string
    {
        return self::METODE_LABEL[$this->metode_bayar] ?? $this->metode_bayar;
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABEL[$this->status_verifikasi] ?? $this->status_verifikasi;
    }
}