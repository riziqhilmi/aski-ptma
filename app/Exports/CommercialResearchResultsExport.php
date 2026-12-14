<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class CommercialResearchResultsExport implements FromCollection, WithHeadings, WithMapping, WithStyles
{
    public function __construct(private readonly Collection $records, private readonly bool $includeMember = false)
    {
    }

    public function collection(): Collection
    {
        return $this->records;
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

    public function map($record): array
    {
        $values = [
            $record->title,
            $record->research_year,
            $record->researchers,
            $record->institution_unit,
            $record->summary,
            $record->funding_source,
        ];

        return $this->includeMember ? [$record->user->email, ...$values] : $values;
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 11],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '123D32']],
                'alignment' => ['vertical' => 'center', 'wrapText' => true],
            ],
        ];
    }
}
