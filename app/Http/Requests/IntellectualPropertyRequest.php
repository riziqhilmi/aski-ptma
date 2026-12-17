<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class IntellectualPropertyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role, ['member', 'admin'], true);
    }

    public function rules(): array
    {
        $record = $this->route('intellectualProperty');
        $ipType = $record instanceof \App\Models\IntellectualProperty ? $record->ip_type : 'Hak Cipta';
        $isCopyright = $ipType === 'Hak Cipta';
        $preserveMissingSintaFields = $record instanceof \App\Models\IntellectualProperty
            && $record->imported_from_sinta;
        $legacyMissingWorkType = $record instanceof \App\Models\IntellectualProperty
            && blank(data_get($record->type_details, 'work_type'));
        $workTypes = [
            'Hak Cipta', 'Paten', 'Paten Sederhana', 'Merek', 'Desain Industri',
            'Indikasi Geografis', 'Rahasia Dagang', 'Desain Tata Letak Sirkuit Terpadu (DTLST)',
            'Perlindungan Varietas Tanaman (PVT)',
        ];

        return [
            'application_number' => ['required', 'string', 'max:255'],
            'application_date' => ['required', 'date'],
            'creator' => ['required', 'string', 'max:255'],
            'rights_holder' => ['required', 'string', 'max:255'],
            'ip_type' => ['required', 'in:'.$ipType],
            'recordation_number' => ['nullable', 'string', 'max:255'],
            'title' => ['required', 'string', 'max:500'],
            'first_published_at' => [$isCopyright && ! $preserveMissingSintaFields ? 'required' : 'nullable', 'date'],
            'protection_period' => [$isCopyright && ! $preserveMissingSintaFields ? 'required' : 'nullable', 'string', 'max:255'],
            'type_details' => [$isCopyright && ! $preserveMissingSintaFields ? 'nullable' : 'prohibited', 'array'],
            'type_details.work_type' => [$isCopyright && ! $preserveMissingSintaFields ? ($legacyMissingWorkType ? 'nullable' : 'required') : 'prohibited', 'in:'.implode(',', $workTypes)],
        ];
    }

    public function attributes(): array
    {
        return [
            'application_number' => 'nomor permohonan',
            'application_date' => 'tanggal permohonan',
            'creator' => 'pencipta',
            'rights_holder' => 'pemegang hak',
            'recordation_number' => 'nomor pencatatan',
            'title' => 'judul ciptaan',
            'first_published_at' => 'tanggal pertama kali diumumkan',
            'protection_period' => 'jangka waktu pelindungan',
            'type_details.work_type' => 'jenis ciptaan',
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'date' => ':attribute harus berupa tanggal yang valid.',
            'string' => ':attribute harus berupa teks.',
            'max' => ':attribute tidak boleh lebih dari :max karakter.',
        ];
    }
}
