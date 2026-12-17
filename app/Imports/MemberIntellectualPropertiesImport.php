<?php

namespace App\Imports;

use App\Models\IntellectualProperty;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Concerns\ToCollection;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class MemberIntellectualPropertiesImport implements ToCollection
{
    private int $created = 0;
    private int $updated = 0;

    public function __construct(private readonly int $memberId)
    {
    }

    public function collection(Collection $rows): void
    {
        $headerRow = null;
        $headers = [];
        foreach ($rows as $index => $row) {
            $candidate = $row->map(fn ($value) => $this->normalizeHeader((string) $value));
            if ($candidate->contains('application_number') || $candidate->contains('nomor_permohonan')) {
                $headerRow = $index;
                $headers = $candidate->all();
                break;
            }
        }

        if ($headerRow === null) {
            throw ValidationException::withMessages(['file' => 'Header file tidak dikenali. Gunakan template HKI atau ekspor IPR Sinta.']);
        }

        $sinta = in_array('nomor_permohonan', $headers, true);
        $errors = [];
        $pending = [];
        $seenNumbers = [];

        foreach ($rows->slice($headerRow + 1) as $index => $row) {
            $data = [];
            foreach ($headers as $column => $header) {
                if ($header !== '') {
                    $data[$header] = $row->get($column);
                }
            }

            if (collect($data)->filter(fn ($value) => filled($value))->isEmpty()) {
                continue;
            }

            $line = $index + 1;
            if ($sinta) {
                $values = $this->mapSintaRow($data, $line, $errors);
                if ($values === null) {
                    continue;
                }
            } else {
                $values = $this->mapTemplateRow($data, $line, $errors);
                if ($values === null) {
                    continue;
                }
            }

            $number = trim((string) $values['application_number']);
            if (isset($seenNumbers[$number])) {
                $errors[] = "Baris {$line}: nomor permohonan {$number} muncul lebih dari sekali dalam file.";
                continue;
            }
            $seenNumbers[$number] = true;
            $values['application_number'] = $number;
            $values['user_id'] = $this->memberId;
            $pending[] = $values;
        }

        if ($errors !== []) {
            throw ValidationException::withMessages(['file' => $errors]);
        }

        if ($pending === []) {
            throw ValidationException::withMessages(['file' => 'File tidak berisi baris data HKI yang dapat diimpor.']);
        }

        foreach ($pending as $values) {
            $record = IntellectualProperty::withTrashed()->firstOrNew([
                'user_id' => $this->memberId,
                'application_number' => $values['application_number'],
            ]);
            $wasExisting = $record->exists;
            $record->fill($values);
            $record->deleted_at = null;
            $record->save();

            $wasExisting ? $this->updated++ : $this->created++;
        }
    }

    private function mapTemplateRow(array $data, int $line, array &$errors): ?array
    {
        foreach (['application_date', 'first_published_at'] as $dateField) {
            if (array_key_exists($dateField, $data)) {
                $data[$dateField] = $this->parseDate($data[$dateField]);
            }
        }

        $workTypes = [
            'Hak Cipta', 'Paten', 'Paten Sederhana', 'Merek', 'Desain Industri',
            'Indikasi Geografis', 'Rahasia Dagang', 'Desain Tata Letak Sirkuit Terpadu (DTLST)',
            'Perlindungan Varietas Tanaman (PVT)',
        ];
        $attributes = [
            'application_number' => 'nomor permohonan', 'application_date' => 'tanggal permohonan',
            'creator' => 'pencipta', 'rights_holder' => 'pemegang hak cipta', 'ip_type' => 'jenis HKI',
            'recordation_number' => 'nomor pencatatan', 'title' => 'judul ciptaan',
            'first_published_at' => 'tanggal pertama diumumkan', 'protection_period' => 'jangka waktu pelindungan',
            'work_type' => 'jenis ciptaan',
        ];
        $validator = Validator::make($data, [
            'application_number' => ['required', 'string', 'max:255'],
            'application_date' => ['required', 'date'],
            'creator' => ['required', 'string', 'max:255'],
            'rights_holder' => ['required', 'string', 'max:255'],
            'ip_type' => ['required', 'in:Hak Cipta'],
            'recordation_number' => ['nullable', 'string', 'max:255'],
            'title' => ['required', 'string', 'max:500'],
            'first_published_at' => ['required', 'date'],
            'protection_period' => ['required', 'string', 'max:255'],
            'work_type' => ['required', 'in:'.implode(',', $workTypes)],
        ], [
            'required' => ':attribute wajib diisi.', 'date' => ':attribute harus berupa tanggal yang valid.',
            'in' => ':attribute tidak sesuai pilihan yang tersedia untuk akun member.', 'max' => ':attribute maksimal :max karakter.',
        ], $attributes);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $errors[] = "Baris {$line}: {$message}";
            }
            return null;
        }

        return [
            'application_number' => $data['application_number'],
            'application_date' => $data['application_date'],
            'creator' => $data['creator'],
            'rights_holder' => $data['rights_holder'],
            'ip_type' => 'Hak Cipta',
            'recordation_number' => filled($data['recordation_number'] ?? null) ? $data['recordation_number'] : null,
            'title' => $data['title'],
            'first_published_at' => $data['first_published_at'],
            'protection_period' => $data['protection_period'],
            'type_details' => ['work_type' => $data['work_type']],
        ];
    }

    private function mapSintaRow(array $data, int $line, array &$errors): ?array
    {
        $number = trim((string) ($data['nomor_permohonan'] ?? ''));
        $title = trim((string) ($data['title'] ?? ''));
        $category = trim((string) ($data['kategori'] ?? ''));
        $date = $this->parseDate($data['filing_date'] ?? null);

        foreach ([
            'nomor_permohonan' => $number,
            'title' => $title,
        ] as $field => $value) {
            if (blank($value)) {
                $labels = ['nomor_permohonan' => 'nomor permohonan', 'title' => 'judul'];
                $errors[] = "Baris {$line}: {$labels[$field]} wajib tersedia pada ekspor Sinta.";
            }
        }

        if (blank($number) || blank($title)) {
            return null;
        }

        $prefix = strtoupper(substr($number, 0, 2));
        if ($prefix === 'EC') {
            $ipType = 'Hak Cipta';
        } elseif ($prefix === 'S0' || $prefix === 'S ') {
            $ipType = str_contains(mb_strtolower($category), 'sederhana') ? 'Paten Sederhana' : 'Paten';
        } else {
            $errors[] = "Baris {$line}: awalan nomor permohonan tidak dikenali untuk menentukan jenis HKI.";
            return null;
        }

        return [
            'application_number' => $number,
            'application_date' => $date,
            'creator' => $this->nullableText($data['inventor'] ?? null),
            'rights_holder' => $this->nullableText($data['pemegang_paten'] ?? null),
            'ip_type' => $ipType,
            'recordation_number' => null,
            'title' => $title,
            'first_published_at' => null,
            'protection_period' => null,
            'type_details' => null,
            'sinta_category' => $category !== '' ? $category : null,
            'imported_from_sinta' => true,
            'sinta_status' => $this->nullableText($data['status'] ?? null),
            'publication_number' => $this->nullableText($data['no_publikasi'] ?? null),
            'registration_number' => $this->nullableText($data['no_registrasi'] ?? null),
            'publication_date' => $this->parseDate($data['tgl_publikasi'] ?? null),
            'reception_date' => $this->parseDate($data['reception_date'] ?? null),
            'registration_date' => $this->parseDate($data['tgl_registrasi'] ?? null),
        ];
    }

    private function parseDate(mixed $value): ?string
    {
        if ($value === null || trim((string) $value) === '' || str_starts_with(trim((string) $value), '0000-00-00') || (is_numeric($value) && (float) $value <= 0)) {
            return null;
        }

        try {
            if (is_numeric($value)) {
                return ExcelDate::excelToDateTimeObject((float) $value)->format('Y-m-d');
            }

            $text = trim((string) $value);
            $months = [
                'januari' => 'January', 'februari' => 'February', 'maret' => 'March',
                'april' => 'April', 'mei' => 'May', 'juni' => 'June', 'juli' => 'July',
                'agustus' => 'August', 'september' => 'September', 'oktober' => 'October',
                'november' => 'November', 'desember' => 'December',
            ];
            $text = preg_replace_callback('/\b('.implode('|', array_keys($months)).')\b/iu', fn ($match) => $months[mb_strtolower($match[0])], $text) ?? $text;
            return Carbon::parse($text)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    private function nullableText(mixed $value): ?string
    {
        $text = trim((string) ($value ?? ''));
        return $text === '' ? null : $text;
    }

    private function normalizeHeader(string $header): string
    {
        $header = mb_strtolower(trim($header));
        $header = preg_replace('/[^\pL\pN]+/u', '_', $header) ?? '';
        $header = trim($header, '_');

        return [
            'judul' => 'title',
            'tanggal_permohonan' => 'filing_date',
            'tgl_permohonan' => 'filing_date',
            'pencipta' => 'inventor',
            'nama_inventor' => 'inventor',
            'pemegang' => 'pemegang_paten',
            'pemegang_hak' => 'pemegang_paten',
            'nomor_publikasi' => 'no_publikasi',
            'tanggal_publikasi' => 'tgl_publikasi',
            'tanggal_registrasi' => 'tgl_registrasi',
            'nomor_registrasi' => 'no_registrasi',
            'tanggal_penerimaan' => 'reception_date',
        ][$header] ?? $header;
    }

    public function counts(): array
    {
        return ['created' => $this->created, 'updated' => $this->updated];
    }
}
