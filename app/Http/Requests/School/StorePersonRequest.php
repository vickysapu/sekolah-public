<?php

namespace App\Http\Requests\School;

use App\Models\SchoolPerson;
use App\Services\MasterData\PersonService;
use Illuminate\Foundation\Http\FormRequest;

/** Validasi create/update data master person dengan tenant-scoped uniqueness. */
class StorePersonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->route('person') === null || $this->route('person')->type === $this->input('type');
    }

    public function rules(): array
    {
        $person = $this->route('person');
        $type = $person?->type ?? $this->input('type', 'student');

        return app(PersonService::class)->rules($person, $type);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nomor_induk' => is_scalar($this->input('nomor_induk')) ? trim((string) $this->input('nomor_induk')) : '',
            'nama' => is_scalar($this->input('nama')) ? trim((string) $this->input('nama')) : '',
        ]);
    }

    /** Semua input scalar sebagai payload (kolom custom masuk JSON data). */
    public function payload(): array
    {
        return collect($this->validated())
            ->union(collect($this->except(['_token', 'type', 'file', 'columns']))->filter(fn ($v) => is_scalar($v))->all())
            ->all();
    }
}
