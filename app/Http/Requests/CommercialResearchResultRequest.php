<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CommercialResearchResultRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role, ['member', 'admin'], true);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'research_year' => ['required', 'integer', 'between:1900,2100'],
            'researchers' => ['required', 'string', 'max:2000'],
            'institution_unit' => ['required', 'string', 'max:255'],
            'summary' => ['required', 'string', 'max:5000'],
            'funding_source' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'judul penelitian',
            'research_year' => 'tahun penelitian',
            'researchers' => 'nama peneliti dan anggota tim',
            'institution_unit' => 'asal institusi atau unit',
            'summary' => 'ringkasan hasil penelitian',
            'funding_source' => 'sumber pendanaan penelitian',
        ];
    }
}
