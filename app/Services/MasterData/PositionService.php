<?php

namespace App\Services\MasterData;

use App\Models\Position;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Jabatan dinamis per sekolah — fondasi integrasi workflow fase berikutnya. */
class PositionService
{
    public function query(array $filters): Builder
    {
        $q = Position::query();

        if ($s = $filters['search'] ?? null) {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $s).'%';
            $q->where(fn (Builder $w) => $w->where('name', 'like', $like)->orWhere('category', 'like', $like));
        }

        if (! empty($filters['category'])) {
            $q->where('category', $filters['category']);
        }

        if (isset($filters['active']) && $filters['active'] !== '') {
            $q->where('is_active', filter_var($filters['active'], FILTER_VALIDATE_BOOLEAN));
        }

        return match ($filters['sort'] ?? 'name') {
            'newest' => $q->latest('id'),
            'usage' => $q->withCount('assignments')->orderByDesc('assignments_count'),
            default => $q->orderBy('name'),
        };
    }

    public function rules(?Position $position = null): array
    {
        return [
            'name' => [
                'required', 'max:80',
                Rule::unique('positions', 'name')
                    ->where('school_id', \App\Support\Tenant::id())
                    ->ignore($position?->id),
            ],
            'category' => ['required', Rule::in(Position::CATEGORIES)],
            'is_active' => ['required', 'boolean'],
        ];
    }

    public function save(Position $position, array $data): Position
    {
        $position->fill([
            'name' => trim((string) $data['name']),
            'category' => $data['category'],
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);
        $position->save();

        AuditLogger::record($position->wasRecentlyCreated ? 'position.created' : 'position.updated', $position);

        return $position;
    }

    /** Jabatan yang masih dipakai penugasan tidak boleh dihapus. */
    public function delete(Position $position): void
    {
        if ($position->assignments()->exists()) {
            throw ValidationException::withMessages([
                'position' => 'Jabatan masih digunakan oleh '. $position->assignments()->count() .' penugasan. Nonaktifkan saja bila tidak dipakai lagi.',
            ]);
        }

        AuditLogger::record('position.deleted', null, ['position' => $position->name]);
        $position->delete();
    }
}
