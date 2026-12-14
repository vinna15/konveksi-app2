<?php

namespace App\Http\Requests;

use App\Models\MasterMaterial;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi formulir pesanan satu pintu (PO Penuh & Makloon) — dipakai Pelanggan dan Admin.
 */
class OrderRequest extends FormRequest
{
    public const MANUAL = '__manual';

    public function authorize(): bool
    {
        return true; // otorisasi ditangani middleware role + OrderPolicy di controller
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['butuh_sample' => $this->boolean('butuh_sample')]);
    }

    public function isUpdate(): bool
    {
        return $this->route('order') !== null;
    }

    public function rules(): array
    {
        $po = $this->input('jenis_pesanan') === 'po_penuh';
        $ekstensi = $po ? 'jpg,jpeg,png,pdf' : 'jpg,jpeg,png,pdf,cdr,ai';

        $rules = [
            'jenis_pesanan' => ['required', Rule::in(['po_penuh', 'makloon'])],
            'bahan_pilihan' => ['required', 'string'],
            'bahan_custom' => ['required_if:bahan_pilihan,custom', 'nullable', 'string', 'max:150'],
            'preferensi_merek_bahan' => ['nullable', 'string', 'max:100'],
            'warna_utama' => ['required', 'string', 'max:50'],
            'warna_utama_manual' => ['required_if:warna_utama,'.self::MANUAL, 'nullable', 'string', 'max:50'],
            'warna_kombinasi' => ['nullable', 'string', 'max:50'],
            'warna_kombinasi_manual' => ['required_if:warna_kombinasi,'.self::MANUAL, 'nullable', 'string', 'max:50'],
            'butuh_sample' => ['boolean'],

            'design_file' => ['nullable', 'file', 'max:10240', 'extensions:'.$ekstensi],
            'link_eksternal' => ['nullable', 'url', 'max:255'],
            'catatan' => ['nullable', 'string', 'max:2000'],

            'sizes' => ['required', 'array', 'min:1'],
            'sizes.*.kategori_produk' => ['required', Rule::in(array_keys(config('konveksi.kategori_produk')))],
            'sizes.*.model_pakaian' => ['required', 'string', 'max:100'],
            'sizes.*.standar_ukuran' => ['required', Rule::in(['indo', 'luar_negeri', 'custom'])],
            'sizes.*.ukuran' => ['required', 'string', 'max:20'],
            'sizes.*.varian' => ['nullable', 'string', 'max:50'],
            'sizes.*.jumlah_awal' => ['required', 'integer', 'min:1', 'max:100000'],
        ];

        // Dimensi custom: kolom yang tampil berbeda per kategori produk (atasan/bawahan/terusan).
        foreach (\App\Models\MasterSize::KOLOM_DIMENSI as $kolom) {
            $rules["sizes.*.{$kolom}"] = ['nullable', 'numeric', 'min:0', 'max:999.99'];
        }

        if (! $this->isUpdate() && $this->user()?->isAdmin()) {
            $rules['customer_id'] = ['required', Rule::exists('users', 'id')->where('role', 'pelanggan')];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'sizes.required' => 'Minimal satu rincian ukuran harus diisi.',
            'sizes.*.jumlah_awal.required' => 'Jumlah pcs wajib diisi.',
            'sizes.*.jumlah_awal.min' => 'Jumlah pcs minimal 1.',
            'sizes.*.kategori_produk.required' => 'Kategori produk wajib dipilih pada setiap baris ukuran.',
            'sizes.*.model_pakaian.required' => 'Model pakaian wajib dipilih pada setiap baris ukuran.',
            'design_file.extensions' => 'Format file tidak didukung untuk jenis pesanan ini.',
            'bahan_custom.required_if' => 'Nama bahan custom wajib diisi.',
            'warna_utama_manual.required_if' => 'Ketik warna utama secara manual.',
            'warna_kombinasi_manual.required_if' => 'Ketik warna kombinasi secara manual.',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            // Maksimal 2 warna: utama + kombinasi, dan keduanya tidak boleh sama.
            $kombinasi = $this->warnaKombinasiFinal();
            if ($kombinasi !== null && mb_strtolower($kombinasi) === mb_strtolower($this->warnaUtamaFinal())) {
                $validator->errors()->add('warna_kombinasi', 'Warna kombinasi tidak boleh sama dengan warna utama.');
            }

            // Ukuran Custom: dimensi wajib sesuai kategori baris (PRD 3.2).
            foreach ((array) $this->input('sizes', []) as $i => $row) {
                if (($row['standar_ukuran'] ?? null) !== 'custom') {
                    continue;
                }
                foreach (config('konveksi.dimensi')[$row['kategori_produk'] ?? ''] ?? [] as $kolom => $meta) {
                    if ($meta['wajib'] && (! isset($row[$kolom]) || (float) $row[$kolom] <= 0)) {
                        $validator->errors()->add("sizes.$i.$kolom", $meta['label'].' wajib diisi untuk ukuran Custom (baris '.($i + 1).').');
                    }
                }
            }

            // Bahan dari katalog harus valid & aktif.
            if ($this->input('bahan_pilihan') !== 'custom' && $this->materialDipilih() === null) {
                $validator->errors()->add('bahan_pilihan', 'Bahan yang dipilih tidak tersedia di katalog.');
            }

            // Berkas desain wajib saat membuat pesanan baru.
            if (! $this->isUpdate()) {
                if ($this->input('jenis_pesanan') === 'po_penuh' && ! $this->hasFile('design_file')) {
                    $validator->errors()->add('design_file', 'Unggah gambar referensi/inspirasi desain.');
                }
                if ($this->input('jenis_pesanan') === 'makloon' && ! $this->hasFile('design_file') && ! $this->filled('link_eksternal')) {
                    $validator->errors()->add('design_file', 'Unggah file desain siap produksi atau isi tautan Google Drive.');
                }
            }
        }];
    }

    /* ----------------------------------------------------------- Hasil olahan */

    public function materialDipilih(): ?MasterMaterial
    {
        $id = $this->input('bahan_pilihan');

        return ctype_digit((string) $id)
            ? MasterMaterial::aktif()->where('kategori_bahan', 'kain_utama')->find((int) $id)
            : null;
    }

    public function warnaUtamaFinal(): string
    {
        return trim($this->input('warna_utama') === self::MANUAL
            ? (string) $this->input('warna_utama_manual')
            : (string) $this->input('warna_utama'));
    }

    public function warnaKombinasiFinal(): ?string
    {
        $nilai = $this->input('warna_kombinasi');
        if ($nilai === null || $nilai === '') {
            return null;
        }

        $nilai = trim($nilai === self::MANUAL ? (string) $this->input('warna_kombinasi_manual') : (string) $nilai);

        return $nilai === '' ? null : $nilai;
    }

    /** Atribut kolom ORDERS yang dihasilkan dari input formulir. */
    public function orderAttributes(): array
    {
        $material = $this->materialDipilih();
        $merek = trim((string) $this->input('preferensi_merek_bahan'));

        return [
            'jenis_pesanan' => $this->input('jenis_pesanan'),
            // Ringkasan model pakaian; disinkronkan ulang oleh OrderService::sinkronUkuran().
            'jenis_produk' => collect((array) $this->input('sizes'))->pluck('model_pakaian')->filter()->unique()->implode(' + ') ?: '-',
            'warna_utama' => $this->warnaUtamaFinal(),
            'warna_kombinasi' => $this->warnaKombinasiFinal(),
            'preferensi_material_id' => $material?->id,
            'preferensi_nama_bahan' => $material?->nama_bahan ?? trim((string) $this->input('bahan_custom')),
            'preferensi_merek_bahan' => $merek !== '' ? $merek : 'Rekomendasi Konveksi',
            'butuh_sample' => (bool) $this->input('butuh_sample'),
        ];
    }

    public function sizesData(): array
    {
        return array_values($this->validated('sizes'));
    }
}