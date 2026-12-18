<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterSchoolRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'admin_username' => Str::lower(trim((string) $this->input('admin_username'))),
            'admin_email' => Str::lower(trim((string) $this->input('admin_email'))),
        ]);
    }

    public function rules(): array
    {
        $noCrlf = 'not_regex:/[\r\n]/'; // mitigasi sementara CVE-2026-48019

        return [
            'name' => ['required', 'string', 'max:150'],
            'npsn' => ['nullable', 'digits:8', 'unique:schools,npsn'],
            'level' => ['required', Rule::in(['paud', 'sd', 'smp', 'sma', 'smk', 'lainnya'])],
            'ownership' => ['required', Rule::in(['negeri', 'swasta'])],
            'address' => ['required', 'string', 'max:500'],
            'city' => ['required', 'string', 'max:100'],
            'province' => ['required', 'string', 'max:100'],
            'school_phone' => ['required', 'string', 'max:30'],
            'school_email' => ['required', 'email:rfc', 'max:150', $noCrlf],
            'responsible_name' => ['required', 'string', 'max:100'],
            'responsible_position' => ['required', 'string', 'max:100'],
            'responsible_phone' => ['required', 'string', 'max:30'],
            'teacher_count' => ['required', 'integer', 'min:0', 'max:100000'],
            'student_count' => ['required', 'integer', 'min:0', 'max:1000000'],
            'admin_name' => ['required', 'string', 'max:100'],
            'admin_email' => ['required', 'email:rfc', 'max:150', $noCrlf, 'unique:users,email'],
            'admin_username' => ['required', 'regex:/^[a-z0-9._-]{3,30}$/', 'unique:users,username'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'documents' => ['required', 'array', 'min:1', 'max:5'],
            'documents.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'terms' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'admin_username.regex' => 'Username 3-30 karakter: huruf kecil, angka, titik, garis bawah, atau strip (tanpa @).',
            'terms.accepted' => 'Anda harus menyetujui kebijakan platform.',
        ];
    }
}