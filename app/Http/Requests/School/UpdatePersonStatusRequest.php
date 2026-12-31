<?php

namespace App\Http\Requests\School;

use App\Services\MasterData\PersonService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePersonStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // otorisasi penuh ditangani middleware permission + global scope tenant
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(PersonService::allowedStatuses($this->route('person')->type))],
            'alasan' => ['nullable', 'max:255'],
        ];
    }
}
