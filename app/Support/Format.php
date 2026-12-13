<?php

namespace App\Support;

class Format
{
    public static function rupiah(float|int|string|null $nilai): string
    {
        $nilai = (float) $nilai;
        $teks = number_format(abs($nilai), 0, ',', '.');

        return ($nilai < 0 ? '-Rp ' : 'Rp ').$teks;
    }

    public static function cm(float|int|string|null $nilai): string
    {
        if ($nilai === null || $nilai === '') {
            return '-';
        }

        return rtrim(rtrim(number_format((float) $nilai, 2, ',', '.'), '0'), ',').' cm';
    }

    /**
     * Nada badge pastel (hijau = positif, merah = kritis, kuning = proses, biru = info).
     * Group: order, payment, design, pengadaan, verifikasi, appointment
     */
    public static function tone(string $group, ?string $value): string
    {
        $map = [
            'order' => [
                'menunggu_desain' => 'warning', 'cek_file' => 'warning', 'revisi' => 'warning',
                'acc_desain' => 'info', 'appointment' => 'info', 'pembuatan_sample' => 'warning',
                'proses_produksi' => 'info', 'selesai' => 'success', 'batal' => 'danger',
            ],
            'payment' => [
                'belum_bayar' => 'warning', 'dp_sebagian' => 'warning', 'dp_lunas' => 'success', 'lunas' => 'success',
            ],
            'design' => [
                'menunggu_review' => 'warning', 'minta_revisi' => 'warning', 'acc_final' => 'success', 'kedaluwarsa' => 'neutral',
            ],
            'pengadaan' => [
                'perlu_dibeli' => 'warning', 'sudah_dibeli' => 'success',
                'diterima_dari_pelanggan' => 'success', 'bahan_rusak' => 'danger',
            ],
            'verifikasi' => [
                'menunggu_cek' => 'warning', 'valid' => 'success', 'ditolak' => 'danger',
            ],
            'appointment' => [
                'menunggu_konfirmasi' => 'warning', 'dikonfirmasi' => 'info', 'reschedule' => 'warning', 'selesai' => 'success',
            ],
        ];

        return $map[$group][$value] ?? 'neutral';
    }

    public static function sapaan(): string
    {
        $jam = (int) now()->format('G');

        return match (true) {
            $jam < 11 => 'Selamat pagi',
            $jam < 15 => 'Selamat siang',
            $jam < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };
    }
}