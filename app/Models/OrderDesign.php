<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class OrderDesign extends Model
{
    public const TIPE_LABEL = [
        'referensi_po' => 'Referensi Pelanggan',
        'mockup_po' => 'Mockup',
        'file_produksi_makloon' => 'File Produksi',
    ];

    public const STATUS_LABEL = [
        'menunggu_review' => 'Menunggu Review',
        'minta_revisi' => 'Minta Revisi',
        'layak_teknis' => 'Layak Teknis',
        'acc_final' => 'ACC Final',
        'kedaluwarsa' => 'Kedaluwarsa',
    ];

    protected $fillable = [
        'order_id', 'uploaded_by', 'tipe_file', 'versi',
        'file_url', 'link_eksternal', 'catatan_revisi', 'status_desain',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function url(): ?string
    {
        return $this->file_url ? Storage::disk('public')->url($this->file_url) : null;
    }

    public function isImage(): bool
    {
        return $this->file_url && preg_match('/\.(jpe?g|png)$/i', $this->file_url) === 1;
    }

    public function tipeLabel(): string
    {
        return self::TIPE_LABEL[$this->tipe_file] ?? $this->tipe_file;
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABEL[$this->status_desain] ?? $this->status_desain;
    }

    public function namaVersi(): string
    {
        return 'V'.$this->versi;
    }
}