<?php

namespace App\Services\Archives;

use App\Models\Archive;
use App\Models\ArchiveActivity;
use App\Models\ArchiveCategory;
use App\Models\PersonPosition;
use App\Models\Position;
use App\Models\SchoolPerson;
use App\Models\Vendor;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Fase 2 — Arsip terpusat.
 *
 * Prinsip:
 * - Snapshot JSON disimpan di `archives`; tabel sumber TIDAK digandakan.
 * - Sumber diberi status 'diarsipkan' sehingga hilang dari daftar aktif modul sumber.
 * - Restore dasar (langsung, dengan permission). Titik integrasi workflow Fase 3/4
 *   disediakan lewat requiresApproval()/restoring-log yang dapat diarahkan ke approval engine.
 * - Semua query memakai model ber-global-scope BelongsToSchool => tenant isolation terjaga.
 */
class ArchiveService
{
    /** Status khusus pada tabel sumber (berbeda dari aktif/nonaktif/dihapus permanen). */
    public const ARCHIVED_STATUS = 'diarsipkan';

    private const PERSON_MODULES = ['student', 'teacher', 'employee', 'parent'];

    public static function defaultCategoryKey(string $module): string
    {
        return match ($module) {
            'student' => 'siswa',
            'teacher' => 'guru',
            'employee' => 'karyawan',
            'parent' => 'orang_tua',
            'vendor' => 'vendor',
            'position' => 'jabatan',
            default => 'umum',
        };
    }

    /** Query ter-filter untuk listing pusat: search, modul, kategori, periode, status. */
    public function query(array $filters): Builder
    {
        $q = Archive::with('category:id,key,label');

        if ($s = $filters['search'] ?? null) {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $s).'%';
            $q->where(fn (Builder $w) => $w
                ->where('title', 'like', $like)
                ->orWhere('source_key', 'like', $like)
                ->orWhere('reason', 'like', $like));
        }

        if (! empty($filters['module']) && isset(Archive::MODULES[$filters['module']])) {
            $q->where('module', $filters['module']);
        }

        if (! empty($filters['category'])) {
            $q->where('category_id', ArchiveCategory::where('key', $filters['category'])->value('id') ?? 0);
        }

        if (! empty($filters['period']) && preg_match('/^\d{4}-\d{2}$/', $filters['period'])) {
            $q->whereBetween('archived_at', [
                $filters['period'].'-01 00:00:00',
                date('Y-m-t 23:59:59', strtotime($filters['period'].'-01')),
            ]);
        }

        if (! empty($filters['status']) && in_array($filters['status'], Archive::STATUSES, true)) {
            $q->where('status', $filters['status']);
        } else {
            $q->whereIn('status', ['archived', 'restored']); // purged hanya via filter eksplisit
        }

        return match ($filters['sort'] ?? 'newest') {
            'oldest' => $q->orderBy('archived_at'),
            'title' => $q->orderBy('title'),
            default => $q->latest('archived_at')->latest('id'),
        };
    }

    /** Periode (Y-m) yang tersedia untuk filter pengelompokan waktu. */
    public function periods(): array
    {
        $expr = DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', archived_at)"
            : "DATE_FORMAT(archived_at, '%Y-%m')";

        return Archive::query()->selectRaw("$expr as p")
            ->groupBy('p')->orderByDesc('p')->pluck('p')->all();
    }

    /** Ambil model sumber dalam tenant (global scope menjaga sekolah aktif; IDOR -> 404). */
    private function sourceModel(string $module, int $id): Model
    {
        $model = match (true) {
            in_array($module, self::PERSON_MODULES, true) => SchoolPerson::where('type', $module)->find($id),
            $module === 'vendor' => Vendor::find($id),
            $module === 'position' => Position::find($id),
            default => null,
        };

        abort_if($model === null, 404, 'Data sumber tidak ditemukan di sekolah ini.');

        return $model;
    }

    /** Bangun snapshot penuh: kolom + data JSON + relasi pendukung. */
    public function buildSnapshot(string $module, Model $source): array
    {
        $snap = ['attributes' => collect($source->attributesToArray())->except(['data', 'school_id'])->all()];

        if ($source instanceof SchoolPerson) {
            $snap['data'] = $source->data ?? [];
            $snap['positions'] = PersonPosition::with('position:id,name,category')
                ->where('person_id', $source->id)->get()
                ->map(fn ($a) => [
                    'position' => $a->position?->name,
                    'year_name' => $a->year_name,
                    'starts_on' => $a->starts_on?->toDateString(),
                    'ends_on' => $a->ends_on?->toDateString(),
                ])->all();
            $snap['member_id'] = $source->member_id;
        } elseif ($source instanceof Vendor) {
            $snap['data'] = $source->data ?? [];
        } elseif ($source instanceof Position) {
            $snap['holders'] = PersonPosition::with(['person:id,type,identifier,name', 'member.user:id,name'])
                ->where('position_id', $source->id)->get()
                ->map(fn ($a) => [
                    'holder' => $a->person?->name ?? $a->member?->user?->name,
                    'kind' => $a->person ? $a->person->type : 'akun',
                    'year_name' => $a->year_name,
                ])->all();
        }

        return $snap;
    }

    /** Arsipkan satu data master. Transaksional: snapshot + status sumber + aktivitas. */
    public function archive(Model $source, string $module, ?string $reason = null, ?int $categoryId = null): Archive
    {
        abort_unless(isset(Archive::MODULES[$module]), 422);

        if ($source->getAttribute('status') === self::ARCHIVED_STATUS) {
            throw ValidationException::withMessages(['archive' => 'Data ini sudah diarsipkan.']);
        }

        if ($categoryId !== null) {
            $categoryId = ArchiveCategory::where('id', $categoryId)->value('id');
            abort_if($categoryId === null, 422, 'Kategori tidak valid untuk sekolah ini.');
        } else {
            $categoryId = $this->ensureDefaultCategory($module)->id;
        }

        $snapshot = $this->buildSnapshot($module, $source);
        $previousStatus = $source->getAttribute('status') ?? 'aktif';
        $snapshot['previous_status'] = $previousStatus;
        $title = $source->name ?? 'Data';
        $key = $source->identifier ?? $source->code ?? null;
        $sourceId = $source->getKey();

        return DB::transaction(function () use ($module, $source, $sourceId, $categoryId, $snapshot, $reason, $title, $key) {
            $existing = Archive::where('module', $module)->where('source_id', $sourceId)
                ->whereIn('status', ['archived', 'restored'])->first();
            if ($existing) {
                throw ValidationException::withMessages(['archive' => 'Data ini sudah memiliki arsip pada sekolah ini.']);
            }

            $archive = Archive::create([
                'category_id' => $categoryId,
                'module' => $module,
                'source_id' => $sourceId,
                'source_key' => $key !== null ? (string) $key : null,
                'title' => $title,
                'snapshot' => $snapshot,
                'reason' => $reason ? mb_substr($reason, 0, 250) : null,
                'status' => 'archived',
                'archived_by' => auth()->id(),
                'archived_at' => now(),
            ]);

            // penanda pada sumber: tidak lagi muncul di daftar aktif modul
            $source->setAttribute('status', self::ARCHIVED_STATUS);
            $source->save();

            $this->log($archive, 'created', 'Data diarsipkan.', ['previous_status' => $previousStatus]);
            AuditLogger::record('archive.created', $archive, ['module' => $module, 'title' => $title]);

            return $archive;
        });
    }

    /** Perbarui metadata arsip (kategori/alasan). Snapshot tetap sebagai bukti asli. */
    public function updateMeta(Archive $archive, array $data): Archive
    {
        if (! empty($data['category_id'])) {
            $data['category_id'] = ArchiveCategory::where('id', $data['category_id'])->value('id');
            abort_if($data['category_id'] === null, 422, 'Kategori tidak valid untuk sekolah ini.');
        }

        $archive->fill([
            'category_id' => $data['category_id'] ?? $archive->category_id,
            'reason' => isset($data['reason']) ? mb_substr((string) $data['reason'], 0, 250) : $archive->reason,
        ])->save();

        $this->log($archive, 'updated', 'Metadata arsip diperbarui.',
            $archive->only(['category_id', 'reason']));
        AuditLogger::record('archive.updated', $archive);

        return $archive->refresh();
    }

    /**
     * Titik integrasi Workflow Engine (Fase 3/4).
     * Saat ini selalu false (restore langsung). Ketika workflow aktif, cukup periksa
     * konfigurasi persetujuan sekolah dan kembalikan true setelah request tercatat.
     */
    protected function requiresApproval(Archive $archive): bool
    {
        return false;
    }

    /** Minta restore. Fase 2: mekanisme dasar langsung; hook approval disiapkan untuk Fase 3/4. */
    public function restore(Archive $archive, ?string $reason = null): Archive
    {
        if ($archive->status !== 'archived') {
            throw ValidationException::withMessages(['restore' => 'Hanya arsip berstatus "archived" yang dapat dikembalikan.']);
        }

        $this->log($archive, 'restoring', 'Restore diminta.', ['alasan' => $reason]);

        if ($this->requiresApproval($archive)) {
            $this->log($archive, 'workflow_requested', 'Menunggu persetujuan workflow (Fase 3).');
            AuditLogger::record('archive.restore_requested', $archive);

            return $archive;
        }

        return DB::transaction(function () use ($archive, $reason) {
            $source = $this->sourceModel($archive->module, (int) $archive->source_id);

            // konflik identifier bila sumber lain memakai nilai yang sama (mis. import ulang)
            $taken = match ($archive->module) {
                'position' => Position::where('id', '!=', $source->id)->where('name', $source->name)->exists(),
                'vendor' => Vendor::where('id', '!=', $source->id)->where('code', $source->code)->exists(),
                default => SchoolPerson::where('id', '!=', $source->id)
                    ->where('type', $archive->module)->where('identifier', $source->identifier)->exists(),
            };
            if ($taken) {
                $this->log($archive, 'restore_denied', 'Restore ditolak: identifier bentrok dengan data aktif.',
                    ['conflict_with' => $source->identifier ?? $source->code ?? $source->name]);
                throw ValidationException::withMessages([
                    'restore' => 'Restore ditolak: nomor induk/kode "'.($source->identifier ?? $source->code ?? $source->name).'" sudah dipakai data aktif lain.',
                ]);
            }

            $restoreTo = $archive->snapshot['previous_status'] ?? 'nonaktif';
            if (! in_array($restoreTo, $this->statusesFor($archive->module), true) || $restoreTo === self::ARCHIVED_STATUS) {
                $restoreTo = 'nonaktif';
            }
            $source->setAttribute('status', $restoreTo);
            $source->save();

            $archive->update([
                'status' => 'restored',
                'restored_by' => auth()->id(),
                'restored_at' => now(),
            ]);

            $this->log($archive, 'restored', 'Data dikembalikan ke modul sumber dengan status '.$restoreTo.'.',
                ['alasan' => $reason, 'status_sumber' => $restoreTo]);
            AuditLogger::record('archive.restored', $archive, ['source_status' => $restoreTo]);

            return $archive->refresh();
        });
    }

    /** Hapus permanen: baris sumber dimusnahkan, arsip ditandai purged (jejak audit tetap). */
    public function purge(Archive $archive, ?string $reason = null): void
    {
        DB::transaction(function () use ($archive, $reason) {
            $source = $archive->source_id ? $this->sourceModel($archive->module, (int) $archive->source_id) : null;

            if ($source) {
                if ($archive->module === 'position') {
                    PersonPosition::where('position_id', $source->id)->delete();
                } else {
                    PersonPosition::where('person_id', $source->id)->delete();
                    $source->update(['member_id' => null]); // akun user tidak ikut terhapus
                }
                $source->delete();
            }

            $this->log($archive, 'purged', 'Arsip dan data sumber dihapus permanen.', ['alasan' => $reason]);
            AuditLogger::record('archive.purged', null, [
                'archive' => $archive->id, 'module' => $archive->module, 'title' => $archive->title,
            ]);

            $archive->update([
                'status' => 'purged',
                'purged_by' => auth()->id(),
                'purged_at' => now(),
            ]);
        });
    }

    public function ensureDefaultCategory(string $module): ArchiveCategory
    {
        $key = self::defaultCategoryKey($module);

        return ArchiveCategory::firstOrCreate(
            ['key' => $key],
            ['label' => 'Arsip '.(Archive::MODULES[$module] ?? $module), 'is_system' => true],
        );
    }

    private function statusesFor(string $module): array
    {
        return match (true) {
            $module === 'student' => SchoolPerson::STATUSES,
            in_array($module, self::PERSON_MODULES, true) => ['aktif', 'nonaktif'],
            $module === 'vendor' => Vendor::STATUSES,
            default => [],
        };
    }

    private function log(Archive $archive, string $action, string $description, array $meta = []): void
    {
        ArchiveActivity::create([
            'archive_id' => $archive->id,
            'action' => $action,
            'description' => $description,
            'meta' => $meta ?: null,
            'user_id' => auth()->id(),
            'created_at' => now(),
        ]);
    }
}
