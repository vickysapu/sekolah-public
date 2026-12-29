<?php

namespace App\Http\Requests;

use App\Models\School;
use App\Services\Accounts\AccountService;
use App\Services\Roles\RoleService;
use App\Support\Tenant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // dijaga middleware school + permission:accounts.manage
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => Str::lower(trim((string) $this->input('email')))]);
    }

    public function rules(): array
    {
        $role = app(AccountService::class)->findRole(School::findOrFail(Tenant::id()), (string) $this->input('role'));

        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email:rfc', 'max:150', 'not_regex:/[\r\n]/'],
            'role' => ['required', function ($attr, $value, $fail) use ($role) {
                if (! $role || ! app(RoleService::class)->canAssign($this->attributes->get('membership'), $role)) {
                    $fail('Role tidak tersedia untuk Anda.');
                }
            }],
            'nis' => [
                Rule::requiredIf($role?->base_type === 'student'), 'nullable', 'string', 'max:30', 'regex:/^[A-Za-z0-9-]+$/',
                Rule::unique('school_members', 'nis')->where('school_id', Tenant::id()),
            ],
        ];
    }
}
