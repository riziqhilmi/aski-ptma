<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SiteContentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'body' => ['nullable', 'string'],
            'metadata.email' => ['nullable', 'email', 'max:255'],
            'metadata.phone' => ['nullable', 'string', 'max:100'],
            'metadata.address' => ['nullable', 'string', 'max:1000'],
            'metadata.instagram' => ['nullable', 'string', 'max:255'],
            'metadata.website' => ['nullable', 'url', 'max:255'],
            'metadata.tiktok' => ['nullable', 'url', 'max:255'],
            'metadata.facebook' => ['nullable', 'url', 'max:255'],
            'metadata.youtube' => ['nullable', 'url', 'max:255'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'judul',
            'body' => 'isi konten',
            'metadata.email' => 'email kontak',
            'metadata.phone' => 'nomor telepon',
            'metadata.address' => 'alamat',
            'metadata.instagram' => 'Instagram',
            'metadata.website' => 'website',
            'metadata.tiktok' => 'tautan TikTok',
            'metadata.facebook' => 'tautan Facebook',
            'metadata.youtube' => 'tautan YouTube',
        ];
    }

    public function messages(): array
    {
        return [
            'logo.image' => 'Logo harus berupa gambar yang valid.',
            'logo.mimes' => 'Logo harus berformat JPG, PNG, atau WebP.',
            'logo.max' => 'Ukuran logo maksimal 4 MB.',
            'metadata.tiktok.url' => 'Tautan TikTok harus berupa URL yang valid.',
            'metadata.facebook.url' => 'Tautan Facebook harus berupa URL yang valid.',
            'metadata.youtube.url' => 'Tautan YouTube harus berupa URL yang valid.',
        ];
    }
}
