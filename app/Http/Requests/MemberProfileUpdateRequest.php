<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Contracts\Validation\Validator;

class MemberProfileUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'member';
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique(User::class)->ignore($this->user()->id)],
            'account_type' => ['required', Rule::in(['individual', 'institution'])],
            'sentra_status' => ['nullable', 'required_if:account_type,institution', 'string', Rule::in(['mandiri', 'lppm', 'lembaga_lain'])],
            'sentra_institution_name' => ['nullable', 'required_if:sentra_status,lembaga_lain', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:25'],
            'address' => ['required', 'string', 'max:1000'],
            'institution_name' => ['nullable', 'required_if:account_type,institution', 'string', 'max:255'],
            'responsible_name' => ['nullable', 'required_if:account_type,institution', 'string', 'max:255'],
            'responsible_position' => ['nullable', 'string', 'max:255'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_avatar' => ['nullable', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $user = $this->user();
            $currentAccountType = $user?->memberProfile?->account_type;

            if (
                $user?->hasVerifiedMembershipPayment()
                && $this->input('account_type') !== $currentAccountType
            ) {
                $validator->errors()->add('account_type', 'Tipe akun terkunci setelah pembayaran keanggotaan terverifikasi.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'avatar.image' => 'File yang diunggah harus berupa gambar.',
            'avatar.mimes' => 'Format foto/logo harus JPG, JPEG, PNG, atau WEBP.',
            'avatar.max' => 'Ukuran foto/logo maksimal 2 MB.',
        ];
    }
}
