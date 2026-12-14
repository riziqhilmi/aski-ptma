<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class CommercialResearchResultsImportTemplateExport implements FromArray, WithHeadings
{
    public function __construct(private readonly bool $includeMember = false)
    {
    }

    public function headings(): array
    {
        $headings = [
            'Judul Penelitian',
            'Tahun Penelitian',
            'Nama Peneliti dan Anggota Tim',
            'Asal Institusi atau Unit',
            'Ringkasan Hasil Penelitian',
            'Sumber Pendanaan Penelitian',
        ];

        return $this->includeMember ? ['Email Member', ...$headings] : $headings;
    }

    public function array(): array
    {
        $sample = [
            'Inovasi Pengolahan Limbah Organik',
            2026,
            'Nama Peneliti 1; Nama Peneliti 2',
            'Universitas / Fakultas / Unit',
            'Ringkasan hasil penelitian ditulis singkat di sini.',
            'Hibah internal / mandiri / mitra industri',
        ];

        return [$this->includeMember ? ['member@example.ac.id', ...$sample] : $sample];
    }
}
