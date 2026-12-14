<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/** Satu sheet Excel generik: judul, judul kolom, baris data, dan kolom berformat angka ribuan. */
class ArraySheet implements FromArray, ShouldAutoSize, WithColumnFormatting, WithHeadings, WithStyles, WithTitle
{
    /**
     * @param  array<int,string>  $judulKolom
     * @param  array<int,array<int,mixed>>  $baris
     * @param  array<int,string>  $kolomAngka  huruf kolom berformat #,##0 (mis. ['D', 'E'])
     */
    public function __construct(
        private string $judul,
        private array $judulKolom,
        private array $baris,
        private array $kolomAngka = [],
    ) {}

    public function array(): array
    {
        return $this->baris;
    }

    public function headings(): array
    {
        return $this->judulKolom;
    }

    public function title(): string
    {
        return mb_substr($this->judul, 0, 31); // batas nama sheet Excel
    }

    public function columnFormats(): array
    {
        $format = [];
        foreach ($this->kolomAngka as $kolom) {
            $format[$kolom] = '#,##0';
        }

        return $format;
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1A435A']],
            ],
        ];
    }
}