<?php

return [
    // Aturan bisnis dari dokumen perancangan (bagian 2.4, 2.7)
    'dp_persen' => 50,
    'kuota_revisi_sample_gratis' => 2,
    'batas_konfirmasi_sample_jam' => 48,
    'tenggat_dekat_hari' => 7,

    // Warna standar (maksimal 2 warna per pesanan: utama + kombinasi)
    'warna' => ['Putih', 'Hitam', 'Navy', 'Abu-abu', 'Merah', 'Biru', 'Hijau', 'Kuning', 'Maroon', 'Cokelat'],

    // Model pakaian dasar (ditambah otomatis dari MASTER_SIZES yang aktif)
    'model_pakaian' => ['Kaos Polos', 'Kaos Polo', 'Hoodie', 'Kemeja', 'Kemeja PDH', 'Jaket'],

    'varian' => ['Lengan Pendek', 'Lengan Panjang', 'Tanpa Lengan'],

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