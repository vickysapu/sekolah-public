<?php

namespace App\Http\Requests\School;

use App\Services\MasterData\VendorService;
use Illuminate\Foundation\Http\FormRequest;

class StoreVendorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return app(VendorService::class)->rules($this->route('vendor'));
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => is_scalar($this->input('code')) ? trim((string) $this->input('code')) : '',
            'name' => is_scalar($this->input('name')) ? trim((string) $this->input('name')) : '',
        ]);
    }
}
