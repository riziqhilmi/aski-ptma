<?php

namespace App\Exports;

use App\Models\Article;
use App\Models\IntellectualProperty;
use App\Models\Membership;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AdminReportExport implements WithMultipleSheets
{
    private const SHEETS = [
        'members' => ReportMembershipsSheet::class,
        'payments' => ReportPaymentsSheet::class,
        'hki' => ReportIntellectualPropertiesSheet::class,
        'articles' => ReportArticlesSheet::class,
    ];

    public function __construct(
        private readonly ?string $periodStart,
        private readonly ?string $periodEnd,
        private readonly array $categories,
    ) {
    }

    public function sheets(): array
    {
        return collect($this->categories)
            ->filter(fn (string $category) => isset(self::SHEETS[$category]))
            ->map(function (string $category) {
                $sheetClass = self::SHEETS[$category];

                return new $sheetClass($this->periodStart, $this->periodEnd);
            })
            ->values()
            ->all();
    }
}

trait WithReportPeriod
{
    protected function applyPeriod(Builder $query, string $column): Builder
    {
        return $query
            ->when($this->periodStart, fn (Builder $query) => $query->whereDate($column, '>=', $this->periodStart))
            ->when($this->periodEnd, fn (Builder $query) => $query->whereDate($column, '<=', $this->periodEnd));
    }
}

trait ReportSheetPresentation
{
    use WithReportPeriod;

    public function startCell(): string
    {
        return 'A5';
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            5 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '123D32']],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [AfterSheet::class => function (AfterSheet $event): void {
            $sheet = $event->sheet->getDelegate();
            $lastColumn = Coordinate::stringFromColumnIndex(count($this->headings()));
            $lastRow = max(5, $sheet->getHighestRow());

            $sheet->mergeCells("A1:{$lastColumn}1");
            $sheet->setCellValue('A1', $this->reportTitle());
            $sheet->setCellValue('A2', 'Periode laporan');
            $sheet->setCellValue('B2', $this->periodLabel());
            $sheet->setCellValue('A3', 'Waktu ekspor');
            $sheet->setCellValue('B3', Carbon::now()->format('d/m/Y H:i'));

            $sheet->getStyle("A1:{$lastColumn}1")->applyFromArray([
                'font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '123D32']],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            ]);
            $sheet->getStyle('A2:A3')->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => '123D32']],
            ]);
            $sheet->getStyle('A2:B3')->applyFromArray([
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'EEF5F2']],
                'borders' => ['bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'D6E5DF']]],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            ]);
            $sheet->getStyle("A5:{$lastColumn}{$lastRow}")->getAlignment()->setVertical(Alignment::VERTICAL_TOP);
            $sheet->getStyle("A6:{$lastColumn}{$lastRow}")->getAlignment()->setWrapText(true);
            $sheet->getStyle("A5:{$lastColumn}{$lastRow}")->getBorders()->getBottom()
                ->setBorderStyle(Border::BORDER_HAIR)
                ->getColor()->setRGB('DDE7E3');
            $sheet->getRowDimension(1)->setRowHeight(30);
            $sheet->getRowDimension(2)->setRowHeight(21);
            $sheet->getRowDimension(3)->setRowHeight(21);
            $sheet->getRowDimension(5)->setRowHeight(34);
            $sheet->freezePane('A6');
            $sheet->setAutoFilter("A5:{$lastColumn}{$lastRow}");
        }];
    }

    private function periodLabel(): string
    {
        if ($this->periodStart && $this->periodEnd) {
            return Carbon::parse($this->periodStart)->format('d/m/Y').' - '.Carbon::parse($this->periodEnd)->format('d/m/Y');
        }

        if ($this->periodStart) {
            return 'Mulai '.Carbon::parse($this->periodStart)->format('d/m/Y');
        }

        if ($this->periodEnd) {
            return 'Sampai '.Carbon::parse($this->periodEnd)->format('d/m/Y');
        }

        return 'Semua periode';
    }
}

class ReportMembershipsSheet implements FromQuery, WithHeadings, WithMapping, WithTitle, WithColumnWidths, WithStyles, WithCustomStartCell, WithEvents
{
    use ReportSheetPresentation;

    public function __construct(private readonly ?string $periodStart, private readonly ?string $periodEnd) {}

    public function title(): string { return 'Anggota'; }
    private function reportTitle(): string { return 'LAPORAN ANGGOTA AKTIF ASKI-PTMA'; }
    public function columnWidths(): array { return ['A' => 14, 'B' => 21, 'C' => 30, 'D' => 25, 'E' => 32, 'F' => 15, 'G' => 38, 'H' => 15, 'I' => 18, 'J' => 30, 'K' => 25, 'L' => 26, 'M' => 20, 'N' => 15, 'O' => 15, 'P' => 22, 'Q' => 20, 'R' => 18]; }

    public function query(): Builder
    {
        return $this->applyPeriod(Membership::query()->with(['user.memberProfile', 'invoice'])->where('status', 'active'), 'starts_at')->latest('starts_at');
    }

    public function headings(): array
    {
        return ['ID Keanggotaan', 'Nomor Anggota', 'Nama Anggota/Institusi', 'Nama Akun', 'Email', 'Telepon', 'Alamat', 'Tipe Akun', 'Status Sentra', 'Nama Sentra/Lembaga', 'Nama Penanggung Jawab', 'Jabatan Penanggung Jawab', 'Status Keanggotaan', 'Mulai Berlaku', 'Akhir Masa Berlaku', 'Nomor Tagihan', 'Nominal Tagihan (IDR)', 'Status Tagihan'];
    }

    public function map($membership): array
    {
        $user = $membership->user;
        $profile = $user?->memberProfile;
        $invoice = $membership->invoice;

        return [
            $membership->id,
            $membership->member_number,
            $profile?->institution_name ?: $user?->name,
            $user?->name,
            $user?->email,
            $profile?->phone,
            $profile?->address,
            match ($profile?->account_type) { 'institution' => 'Institusi', 'individual' => 'Individu', default => '-' },
            match ($profile?->sentra_status) {
                'mandiri' => 'Mandiri',
                'lppm' => 'LPPM',
                'lembaga_lain' => 'Lembaga lain',
                default => '-',
            },
            $profile?->sentra_institution_name ?: $profile?->institution_name,
            $profile?->responsible_name,
            $profile?->responsible_position,
            $membership->status === 'active' ? 'Aktif' : $membership->status,
            $membership->starts_at?->format('d/m/Y'),
            $membership->ends_at?->format('d/m/Y'),
            $invoice?->number,
            $invoice?->amount,
            $invoice ? (\App\Models\Invoice::statusLabels()[$invoice->status] ?? $invoice->status) : '-',
        ];
    }
}

class ReportPaymentsSheet implements FromQuery, WithHeadings, WithMapping, WithTitle, WithColumnWidths, WithStyles, WithCustomStartCell, WithEvents
{
    use ReportSheetPresentation;

    public function __construct(private readonly ?string $periodStart, private readonly ?string $periodEnd) {}

    public function title(): string { return 'Pembayaran'; }
    private function reportTitle(): string { return 'LAPORAN PEMBAYARAN ASKI-PTMA'; }
    public function columnWidths(): array { return ['A' => 15, 'B' => 26, 'C' => 32, 'D' => 27, 'E' => 24, 'F' => 20, 'G' => 18, 'H' => 20, 'I' => 18, 'J' => 24, 'K' => 22, 'L' => 22, 'M' => 24, 'N' => 45]; }

    public function query(): Builder
    {
        return $this->applyPeriod(Payment::query()->with(['user.memberProfile', 'invoice', 'reviewer']), 'payments.created_at')->latest('payments.created_at');
    }

    public function headings(): array
    {
        return ['ID Pembayaran', 'Nama Member', 'Email', 'Institusi', 'Nomor Tagihan', 'Tanggal Terbit Tagihan', 'Jatuh Tempo', 'Nominal (IDR)', 'Status Tagihan', 'Status Pembayaran', 'Waktu Bukti Dikirim', 'Waktu Ditinjau', 'Ditinjau Oleh', 'Catatan Admin'];
    }

    public function map($payment): array
    {
        return [
            $payment->id,
            $payment->user?->name,
            $payment->user?->email,
            $payment->user?->memberProfile?->institution_name,
            $payment->invoice?->number,
            $payment->invoice?->issued_at?->format('d/m/Y'),
            $payment->invoice?->due_at?->format('d/m/Y'),
            $payment->invoice?->amount,
            $payment->invoice ? (\App\Models\Invoice::statusLabels()[$payment->invoice->status] ?? $payment->invoice->status) : '-',
            Payment::statusLabels()[$payment->status] ?? $payment->status,
            $payment->created_at?->format('d/m/Y H:i'),
            $payment->reviewed_at?->format('d/m/Y H:i'),
            $payment->reviewer?->name,
            $payment->admin_note,
        ];
    }
}

class ReportIntellectualPropertiesSheet implements FromQuery, WithHeadings, WithMapping, WithTitle, WithColumnWidths, WithStyles, WithCustomStartCell, WithEvents
{
    use ReportSheetPresentation;

    public function __construct(private readonly ?string $periodStart, private readonly ?string $periodEnd) {}

    public function title(): string { return 'Data HKI'; }
    private function reportTitle(): string { return 'LAPORAN DATA KEKAYAAN INTELEKTUAL'; }
    public function columnWidths(): array { return ['A' => 14, 'B' => 26, 'C' => 32, 'D' => 28, 'E' => 24, 'F' => 20, 'G' => 48, 'H' => 22, 'I' => 28, 'J' => 42, 'K' => 28, 'L' => 30, 'M' => 24, 'N' => 24, 'O' => 24, 'P' => 22, 'Q' => 24, 'R' => 20, 'S' => 24, 'T' => 20, 'U' => 20, 'V' => 18]; }

    public function query(): Builder
    {
        return $this->applyPeriod(IntellectualProperty::query()->with('user.memberProfile'), 'application_date')->latest('application_date');
    }

    public function headings(): array
    {
        return ['ID Data HKI', 'Nama Member', 'Email', 'Institusi', 'Nomor Permohonan', 'Tanggal Permohonan', 'Judul', 'Jenis HKI', 'Kategori SINTA', 'Rincian Jenis', 'Pencipta', 'Pemegang Hak', 'Nomor Pencatatan', 'Tanggal Pertama Diumumkan', 'Periode Pelindungan', 'Status SINTA', 'Nomor Publikasi', 'Tanggal Publikasi', 'Nomor Pendaftaran', 'Tanggal Penerimaan', 'Tanggal Pendaftaran', 'Diimpor dari SINTA'];
    }

    public function map($record): array
    {
        return [
            $record->id,
            $record->user?->name,
            $record->user?->email,
            $record->user?->memberProfile?->institution_name,
            $record->application_number,
            $record->application_date?->format('d/m/Y'),
            $record->title,
            $record->ip_type,
            $record->sinta_category,
            $record->type_details ? json_encode($record->type_details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            $record->creator,
            $record->rights_holder,
            $record->recordation_number,
            $record->first_published_at?->format('d/m/Y'),
            $record->protection_period,
            $record->sinta_status,
            $record->publication_number,
            $record->publication_date?->format('d/m/Y'),
            $record->registration_number,
            $record->reception_date?->format('d/m/Y'),
            $record->registration_date?->format('d/m/Y'),
            $record->imported_from_sinta ? 'Ya' : 'Tidak',
        ];
    }
}

class ReportArticlesSheet implements FromQuery, WithHeadings, WithMapping, WithTitle, WithColumnWidths, WithStyles, WithCustomStartCell, WithEvents
{
    use ReportSheetPresentation;

    public function __construct(private readonly ?string $periodStart, private readonly ?string $periodEnd) {}

    public function title(): string { return 'Berita Terbit'; }
    private function reportTitle(): string { return 'LAPORAN BERITA TERBIT ASKI-PTMA'; }
    public function columnWidths(): array { return ['A' => 14, 'B' => 42, 'C' => 28, 'D' => 25, 'E' => 32, 'F' => 22, 'G' => 48, 'H' => 72, 'I' => 22, 'J' => 22]; }

    public function query(): Builder
    {
        return $this->applyPeriod(Article::query()->with('author'), 'published_at')->where('status', Article::STATUS_PUBLISHED)->latest('published_at');
    }

    public function headings(): array
    {
        return ['ID Berita', 'Judul', 'Slug', 'Penulis', 'Email Penulis', 'Tanggal Terbit', 'Ringkasan', 'Isi Berita Lengkap', 'Dibuat Pada', 'Diperbarui Pada'];
    }

    public function map($article): array
    {
        return [
            $article->id,
            $article->title,
            $article->slug,
            $article->author?->name,
            $article->author?->email,
            $article->published_at?->format('d/m/Y H:i'),
            $article->excerpt,
            html_entity_decode(strip_tags(preg_replace('/<br\s*\/?>|<\/(p|div|li)>/i', "\n", $article->body))),
            $article->created_at?->format('d/m/Y H:i'),
            $article->updated_at?->format('d/m/Y H:i'),
        ];
    }
}
