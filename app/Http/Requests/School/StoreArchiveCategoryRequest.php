<?php

namespace App\Http\Requests\School;

use App\Support\Tenant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validasi create/update kategori arsip (uniqueness per sekolah). */
class StoreArchiveCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $ignore = $this->route('category')?->id;

        return [
            'key' => [
                'required', 'max:50', 'regex:/^[a-z0-9_]+$/',
                Rule::unique('archive_categories', 'key')->where('school_id', Tenant::id())->ignore($ignore),
            ],
            'label' => ['required', 'max:80'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'key' => is_scalar($this->input('key')) ? mb_strtolower(trim((string) $this->input('key'))) : '',
            'label' => is_scalar($this->input('label')) ? trim((string) $this->input('label')) : '',
        ]);
    }
}
