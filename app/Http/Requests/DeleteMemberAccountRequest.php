<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class DeleteMemberAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin'
            && $this->route('user') instanceof User
            && $this->route('user')->role === 'member';
    }

    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string', 'current_password'],
            'email_confirmation' => ['required', 'string', 'max:255'],
            'confirmation_phrase' => ['required', 'string', 'in:HAPUS AKUN'],
            'reason' => ['required', 'string', 'min:5', 'max:250'],
            'acknowledge' => ['accepted'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $member = $this->route('user');
            $confirmation = (string) $this->input('email_confirmation', '');

            if ($member instanceof User && ! hash_equals((string) $member->email, $confirmation)) {
                $validator->errors()->add('email_confirmation', 'Email harus sama persis dengan email akun Member.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'current_password.required' => 'Password admin wajib diisi.',
            'current_password.current_password' => 'Password admin tidak sesuai.',
            'email_confirmation.required' => 'Ketik email Member untuk konfirmasi.',
            'confirmation_phrase.in' => 'Ketik frasa HAPUS AKUN dengan tepat.',
            'reason.required' => 'Alasan penghapusan wajib diisi.',
            'reason.min' => 'Alasan cukup singkat, minimal 5 karakter.',
            'reason.max' => 'Alasan maksimal 250 karakter.',
            'acknowledge.accepted' => 'Konfirmasi bahwa Anda memahami dampak penghapusan akun wajib dicentang.',
        ];
    }
}
