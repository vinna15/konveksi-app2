<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ProductionLog extends Model
{
    protected $fillable = [
        'order_id', 'updated_by', 'tahapan', 'foto_progres',
        'jumlah_lolos', 'jumlah_perbaikan', 'jumlah_reject', 'keterangan',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function tahapanLabel(): string
    {
        return config('konveksi.tahapan')[$this->tahapan] ?? $this->tahapan;
    }

    public function fotoUrl(): ?string
    {
        return $this->foto_progres ? Storage::disk('public')->url($this->foto_progres) : null;
    }

    /** Validasi QC: lolos + perbaikan + reject harus sama persis dengan jumlah_total pesanan. */
    public static function validasiHasilQC(int $lolos, int $perbaikan, int $reject, int $jumlahTotal): bool
    {
        return ($lolos + $perbaikan + $reject) === $jumlahTotal;
    }
}