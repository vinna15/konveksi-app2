<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class MasterMaterial extends Model
{
    protected $fillable = ['nama_bahan', 'merek_default', 'kategori_bahan', 'satuan_ukur', 'status_aktif'];

    protected function casts(): array
    {
        return ['status_aktif' => 'boolean'];
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status_aktif', true);
    }

    public function kategoriLabel(): string
    {
        return config('konveksi.kategori_bahan')[$this->kategori_bahan] ?? $this->kategori_bahan;
    }
}