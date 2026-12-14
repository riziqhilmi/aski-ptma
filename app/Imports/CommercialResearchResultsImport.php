<?php

namespace App\Imports;

use App\Models\CommercialResearchResult;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Concerns\ToCollection;

class CommercialResearchResultsImport implements ToCollection
{
    private int $created = 0;

    /** @var array<string, int|null> */
    private array $memberIds = [];

    public function __construct(private readonly ?int $memberId = null)
    {
    }

    public function collection(Collection $rows): void
    {
        $headerRow = null;
        $headers = [];

        foreach ($rows as $index => $row) {
            $candidate = $row->map(fn ($value) => $this->normalizeHeader((string) $value));
            if ($candidate->contains('judul_penelitian') && $candidate->contains('ringkasan_hasil_penelitian')) {
                $headerRow = $index;
                $headers = $candidate->all();
                break;
            }
        }

        if ($headerRow === null) {
            throw ValidationException::withMessages(['file' => 'Header file tidak dikenali. Unduh template Hasil Riset Potensi Komersil terlebih dahulu.']);
        }

        $errors = [];
        $pending = [];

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
            $values = $this->mapRow($data, $line, $errors);
            if ($values !== null) {
                $pending[] = $values;
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages(['file' => $errors]);
        }

        if ($pending === []) {
            throw ValidationException::withMessages(['file' => 'File tidak berisi baris hasil riset yang dapat diimpor.']);
        }

        foreach ($pending as $values) {
            CommercialResearchResult::create($values + ['commercial_potential' => '']);
            $this->created++;
        }
    }

    private function mapRow(array $data, int $line, array &$errors): ?array
    {
        $title = $this->value($data, ['judul_penelitian', 'title']);
        $year = $this->value($data, ['tahun_penelitian', 'research_year']);
        $researchers = $this->value($data, ['nama_peneliti_dan_anggota_tim', 'peneliti', 'researchers']);
        $institution = $this->value($data, ['asal_institusi_atau_unit', 'institusi', 'institution_unit']);
        $summary = $this->value($data, ['ringkasan_hasil_penelitian', 'ringkasan', 'summary']);
        $funding = $this->value($data, ['sumber_pendanaan_penelitian', 'sumber_pendanaan', 'funding_source']);

        $validator = Validator::make([
            'title' => $title,
            'research_year' => $year,
            'researchers' => $researchers,
            'institution_unit' => $institution,
            'summary' => $summary,
            'funding_source' => $funding,
        ], [
            'title' => ['required', 'string', 'max:255'],
            'research_year' => ['required', 'integer', 'between:1900,2100'],
            'researchers' => ['required', 'string', 'max:2000'],
            'institution_unit' => ['required', 'string', 'max:255'],
            'summary' => ['required', 'string', 'max:5000'],
            'funding_source' => ['nullable', 'string', 'max:500'],
        ], [
            'required' => ':attribute wajib diisi.',
            'integer' => ':attribute harus berupa tahun yang valid.',
            'between' => ':attribute harus di antara :min dan :max.',
            'max' => ':attribute maksimal :max karakter.',
        ], [
            'title' => 'judul penelitian',
            'research_year' => 'tahun penelitian',
            'researchers' => 'nama peneliti dan anggota tim',
            'institution_unit' => 'asal institusi atau unit',
            'summary' => 'ringkasan hasil penelitian',
            'funding_source' => 'sumber pendanaan penelitian',
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $errors[] = "Baris {$line}: {$message}";
            }
            return null;
        }

        $ownerId = $this->memberId ?? $this->resolveMemberId($this->value($data, ['email_member', 'member_email']), $line, $errors);
        if ($ownerId === null) {
            return null;
        }

        return $validator->validated() + ['user_id' => $ownerId];
    }

    private function resolveMemberId(mixed $email, int $line, array &$errors): ?int
    {
        $email = mb_strtolower(trim((string) $email));
        if ($email === '') {
            $errors[] = "Baris {$line}: Email Member wajib diisi untuk import Admin.";
            return null;
        }

        if (! array_key_exists($email, $this->memberIds)) {
            $this->memberIds[$email] = User::query()
                ->whereRaw('LOWER(email) = ?', [$email])
                ->where('role', 'member')
                ->value('id');
        }

        if ($this->memberIds[$email] === null) {
            $errors[] = "Baris {$line}: Email {$email} tidak ditemukan sebagai akun Member.";
            return null;
        }

        return $this->memberIds[$email];
    }

    private function value(array $data, array $keys): mixed
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $data)) {
                return $data[$key];
            }
        }

        return null;
    }

    private function normalizeHeader(string $header): string
    {
        $header = mb_strtolower(trim($header));
        $header = preg_replace('/[^\pL\pN]+/u', '_', $header) ?? '';
        return trim($header, '_');
    }

    public function count(): int
    {
        return $this->created;
    }
}
