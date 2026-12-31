<?php

namespace App\Http\Requests\School;

use App\Models\Archive;
use App\Services\Archives\ArchiveService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validasi aksi arsip: archive (dari sumber), restore, dan purge. authorize = true (permission dijaga middleware route). */
class ArchiveActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return match ($this->route()->getName()) {
            'school.archives.store' => [
                'module' => ['required', Rule::in(array_keys(Archive::MODULES))],
                'source_id' => ['required', 'integer', 'min:1'],
                'reason' => ['nullable', 'max:255'],
                'category_id' => ['nullable', 'integer'],
            ],
            'school.archives.restore' => [
                'reason' => ['nullable', 'max:255'],
            ],
            'school.archives.destroy' => [
                'confirm_title' => ['required', 'string', 'max:150'],
                'reason' => ['nullable', 'max:255'],
            ],
            default => [
                'category_id' => ['nullable', Rule::exists('archive_categories', 'id')],
                'reason' => ['nullable', 'max:255'],
            ],
        };
    }

    /** Konfirmasi penghapusan permanen harus persis sama dengan judul arsip. */
    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            if ($this->route()->getName() !== 'school.archives.destroy') {
                return;
            }
            $archive = $this->route('archive');
            if ($archive instanceof Archive
                && trim(mb_strtolower((string) $this->input('confirm_title'))) !== trim(mb_strtolower($archive->title))) {
                $v->errors()->add('confirm_title', 'Konfirmasi tidak cocok. Ketik persis judul arsip untuk menghapus permanen.');
            }
        });
    }
}
