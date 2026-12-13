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
            'jenis_produk' => ['required', 'string', 'max:100'],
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
            'sizes.*.standar_ukuran' => ['required', Rule::in(['indo', 'luar_negeri', 'custom'])],
            'sizes.*.ukuran' => ['required', 'string', 'max:20'],
            'sizes.*.varian' => ['nullable', 'string', 'max:50'],
            'sizes.*.jumlah_awal' => ['required', 'integer', 'min:1', 'max:100000'],
            'sizes.*.lingkar_dada' => ['required_if:sizes.*.standar_ukuran,custom', 'nullable', 'numeric', 'min:1', 'max:999.99'],
            'sizes.*.panjang_baju' => ['required_if:sizes.*.standar_ukuran,custom', 'nullable', 'numeric', 'min:1', 'max:999.99'],
            'sizes.*.panjang_lengan' => ['nullable', 'numeric', 'min:0', 'max:999.99'],
        ];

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
            'sizes.*.lingkar_dada.required_if' => 'Lingkar dada wajib diisi untuk ukuran Custom.',
            'sizes.*.panjang_baju.required_if' => 'Panjang baju wajib diisi untuk ukuran Custom.',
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
            'jenis_produk' => trim($this->input('jenis_produk')),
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