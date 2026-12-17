<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
class MembershipDocumentSettingRequest extends FormRequest { public function authorize(): bool { return $this->user()?->role === 'admin'; } public function rules(): array { return ['title' => ['required','string','max:120'], 'number_prefix' => ['required','string','max:40']]; } }
