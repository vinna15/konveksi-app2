<?php

return [
    // Aturan bisnis dari dokumen perancangan (bagian 2.4, 2.7)
    'dp_persen' => 50,
    'kuota_revisi_sample_gratis' => 2,
    'batas_konfirmasi_sample_jam' => 48,
    'tenggat_dekat_hari' => 7,

    // Warna standar (maksimal 2 warna per pesanan: utama + kombinasi)
    'warna' => ['Putih', 'Hitam', 'Navy', 'Abu-abu', 'Merah', 'Biru', 'Hijau', 'Kuning', 'Maroon', 'Cokelat'],

    // Kategori produk (PRD 3.2): menentukan kolom dimensi ukuran yang tampil.
    // Setelan = satu kelompok Atasan + satu kelompok Bawahan dalam satu pesanan.
    'kategori_produk' => [
        'atasan' => 'Atasan',
        'bawahan' => 'Bawahan',
        'terusan' => 'Terusan',
    ],

    // Dimensi (cm) per kategori. Kunci = nama kolom di MASTER_SIZES & ORDER_SIZES.
    // Nilai PRD tidak merinci kolomnya; ini asumsi yang dapat diubah di sini.
    'dimensi' => [
        'atasan' => [
            'lingkar_dada' => ['label' => 'Lingkar Dada', 'wajib' => true],
            'panjang_baju' => ['label' => 'Panjang Baju', 'wajib' => true],
            'panjang_lengan' => ['label' => 'Panjang Lengan', 'wajib' => false],
        ],
        'bawahan' => [
            'lingkar_pinggang' => ['label' => 'Lingkar Pinggang', 'wajib' => true],
            'lingkar_pinggul' => ['label' => 'Lingkar Pinggul', 'wajib' => true],
            'panjang_bawahan' => ['label' => 'Panjang Bawahan', 'wajib' => true],
        ],
        'terusan' => [
            'lingkar_dada' => ['label' => 'Lingkar Dada', 'wajib' => true],
            'lingkar_pinggang' => ['label' => 'Lingkar Pinggang', 'wajib' => true],
            'panjang_baju' => ['label' => 'Panjang Baju', 'wajib' => true],
            'panjang_lengan' => ['label' => 'Panjang Lengan', 'wajib' => false],
        ],
    ],

    // Model pakaian dasar per kategori (ditambah otomatis dari MASTER_SIZES yang aktif)
    'model_pakaian' => [
        'atasan' => ['Kaos Polos', 'Kaos Polo', 'Kemeja', 'Kemeja PDH', 'Hoodie', 'Jaket'],
        'bawahan' => ['Celana Panjang', 'Celana Pendek', 'Rok'],
        'terusan' => ['Dress', 'Jumpsuit'],
    ],

    // Pilihan varian per kategori (daftar awal; pelanggan juga bisa memilih "Lainnya" dan mengetik manual).
    // Bawahan sengaja kosong: variasinya beragam, jadi diketik manual sampai daftar dari konveksi tersedia.
    'varian' => [
        'atasan' => ['Lengan Pendek', 'Lengan Panjang', 'Tanpa Lengan'],
        'bawahan' => [],
        'terusan' => ['Lengan Pendek', 'Lengan Panjang', 'Tanpa Lengan'],
    ],

    'kategori_bahan' => [
        'kain_utama' => 'Kain Utama',
        'aksesoris' => 'Aksesoris',
        'kemasan_label' => 'Kemasan & Label',
        'sablon_bordir' => 'Sablon & Bordir',
    ],

    'tahapan' => [
        'pembuatan_sample' => 'Pembuatan Sample',
        'revisi_sample' => 'Revisi Sample',
        'acc_sample' => 'Sample di-ACC',
        'potong' => 'Potong',
        'sablon_bordir' => 'Sablon / Bordir',
        'jahit' => 'Jahit',
        'qc' => 'Quality Control',
        'selesai' => 'Selesai',
    ],
];