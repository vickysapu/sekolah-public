<?php

namespace App\Http\Requests\School;

use App\Services\MasterData\PositionService;
use Illuminate\Foundation\Http\FormRequest;

class StorePositionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return app(PositionService::class)->rules($this->route('position'));
    }


    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => is_scalar($this->input('name')) ? trim((string) $this->input('name')) : '',
            'is_active' => $this->boolean('is_active'),
        ]);
    }
}
