<?php

namespace App\Http\Requests;

use App\Services\Accounts\AccountService;
use App\Support\Tenant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // akses dijaga middleware school + school.role:admin
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => Str::lower(trim((string) $this->input('email')))]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email:rfc', 'max:150', 'not_regex:/[\r\n]/'], // mitigasi CVE-2026-48019
            'role' => ['required', Rule::in(AccountService::ROLES)],
            'nis' => [
                'required_if:role,student', 'nullable', 'string', 'max:30', 'regex:/^[A-Za-z0-9-]+$/',
                Rule::unique('school_members', 'nis')->where('school_id', Tenant::id()),
            ],
        ];
    }
}