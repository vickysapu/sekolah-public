<?php

namespace App\Services\MasterData;

use App\Models\PersonPosition;
use App\Models\Position;
use App\Models\School;
use App\Models\SchoolMember;
use App\Models\SchoolPerson;
use App\Models\StudentGuardian;
use App\Models\StudentStatusHistory;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Business logic data master person (siswa, guru, karyawan, orang tua).
 * Seluruh query dan write selalu berada dalam batas tenant (sekolah aktif).
 */
class PersonService
{
    /** Kolom baku yang disimpan di kolom tabel, bukan di JSON `data`. */
    public const BASE = ['nomor_induk', 'nama', 'email'];

    /** Kolom turunan yang tidak boleh diisi dari request. */
    private const RESERVED = ['member_id', 'school_id', 'created_at', 'updated_at', 'type', 'identifier', 'name', 'status'];

    public static function allowedStatuses(string $type): array
    {
        return $type === 'student' ? SchoolPerson::STATUSES : ['aktif', 'nonaktif'];
    }

    /** Query ter-filter untuk index / export. */
    public function query(string $type, array $filters): Builder
    {
        $q = SchoolPerson::where('type', $type);

        if ($s = $filters['search'] ?? null) {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $s).'%';
            $q->where(fn (Builder $w) => $w
                ->where('name', 'like', $like)
                ->orWhere('identifier', 'like', $like)
                ->orWhere('email', 'like', $like));
        }

        if (! empty($filters['status'])) {
            $q->where('status', $filters['status']);
        }

        if (! empty($filters['kelas'])) {
            $q->whereJsonContains('data->kelas', $filters['kelas']);
        }

        return match ($filters['sort'] ?? 'name') {
            'newest' => $q->latest('id'),
            'oldest' => $q->oldest('id'),
            default => $q->orderBy('name'),
        };
    }

    /** Validasi input form/API. */
    public function rules(?SchoolPerson $person, string $type): array
    {
        return [
            'nomor_induk' => [
                'required', 'max:30', 'regex:/^[A-Za-z0-9.\-]+$/',
                Rule::unique('school_people', 'identifier')
                    ->where('school_id', Tenant::id())
                    ->where('type', $type)
                    ->ignore($person?->id),
            ],
            'nama' => ['required', 'max:100'],
            'email' => ['nullable', 'email:rfc', 'max:150', 'not_regex:/[\r\n]/'],
            'status' => ['nullable', Rule::in(self::allowedStatuses($type))],
            'telepon' => ['nullable', 'max:30', 'regex:/^[0-9+\-\s]+$/'],
            'nis_anak' => ['nullable', 'max:30'],
            'kelas' => ['nullable', 'max:50'],
            'position_ids' => ['nullable', 'array'],
            'position_ids.*' => ['integer'],
            'alasan_status' => ['nullable', 'max:255'],
        ];
    }

    /** Simpan (create/update) satu person beserta penugasan jabatan bila dikirim. */
    public function save(SchoolPerson $person, array $row): SchoolPerson
    {
        $extra = $this->normalizeExtra($person, $row);
        $isNew = ! $person->exists;

        $person->fill([
            'identifier' => trim((string) $row['nomor_induk']),
            'name' => trim((string) $row['nama']),
            'email' => Str::lower(trim((string) ($row['email'] ?? ''))) ?: null,
            'status' => $row['status'] ?? $person->status ?? 'aktif',
        ]);

        $from = $person->exists ? $person->getOriginal('status') : null;
        $person->save();

        if ($isNew) {
            $this->recordStatusHistory($person, null, $person->status, $row['alasan_status'] ?? null);
        } elseif ($person->status !== $from) {
            $this->recordStatusHistory($person, $from, $person->status, $row['alasan_status'] ?? null);
        }

        $person->update(['data' => $extra]);

        if (array_key_exists('position_ids', $row) && in_array($person->type, ['teacher', 'employee'], true)) {
            $this->syncPositions($person, (array) $row['position_ids']);
        }

        AuditLogger::record($isNew ? 'masterdata.person_created' : 'masterdata.person_updated', $person, ['type' => $person->type]);

        return $person->refresh();
    }

    /** Gabungkan kolom bebas baru ke JSON data tanpa menghapus custom field yang sudah ada. */
    private function normalizeExtra(SchoolPerson $person, array $row): array
    {
        $skip = array_merge(self::BASE, self::RESERVED, ['_token', 'type', 'status', 'alasan_status', 'position_ids', 'file', 'columns']);
        $data = $person->data ?? [];

        foreach ($row as $k => $v) {
            if (in_array($k, $skip, true) || ! preg_match('/^[a-z0-9_\-\.]{1,40}$/i', $k)) {
                continue;
            }
            $v = is_scalar($v) ? trim((string) $v) : '';
            if ($v === '') {
                unset($data[$k]);
            } else {
                $data[$k] = Str::limit($v, 255, '');
            }
        }

        return $data;
    }

    /** Hapus person dengan aturan relasi. */
    public function delete(SchoolPerson $person): void
    {
        if ($person->positions()->exists()) {
            throw ValidationException::withMessages(['person' => 'Data masih memiliki penugasan jabatan. Hapus penugasan terlebih dahulu.']);
        }

        if ($person->member_id
            && StudentGuardian::whereIn('parent_member_id', [$person->member_id])->whereIn('status', ['pending', 'verified'])->exists()) {
            throw ValidationException::withMessages(['person' => 'Orang tua ini masih tertaut ke siswa. Cabut relasi wali terlebih dahulu.']);
        }

        DB::transaction(function () use ($person) {
            // lepaskan tautan akun (akun user tidak ikut terhapus), lalu hapus datanya
            $person->update(['member_id' => null]);
            $name = $person->name;
            $person->delete();
            AuditLogger::record('masterdata.person_deleted', null, ['type' => $person->type, 'name' => $name, 'identifier' => $person->identifier]);
        });
    }

    public function setStatus(SchoolPerson $person, string $status, ?string $reason = null): SchoolPerson
    {
        if (! in_array($status, self::allowedStatuses($person->type), true)) {
            throw ValidationException::withMessages(['status' => 'Status tidak valid untuk jenis data ini.']);
        }

        if ($person->status === $status) {
            return $person;
        }

        $from = $person->status;
        $person->update(['status' => $status]);
        $this->recordStatusHistory($person, $from, $status, $reason);

        return $person;
    }

    private function recordStatusHistory(SchoolPerson $person, ?string $from, string $to, ?string $reason): void
    {
        StudentStatusHistory::create([
            'person_id' => $person->id,
            'from_status' => $from,
            'to_status' => $to,
            'reason' => $reason ? Str::limit($reason, 250) : null,
            'changed_by' => auth()->id(),
            'changed_at' => now(),
        ]);
        AuditLogger::record('masterdata.status_changed', $person, ['from' => $from, 'to' => $to]);
    }

    /** Sinkronkan penugasan jabatan person. Riwayat pada periode berbeda tidak disentuh. */
    public function syncPositions(SchoolPerson $person, array $positionIds, ?string $yearName = null): void
    {
        $positionIds = array_values(array_unique(array_filter(array_map('intval', $positionIds))));
        $valid = $positionIds ? Position::query()->whereIn('id', $positionIds)->pluck('id')->all() : [];

        if (count($valid) !== count($positionIds)) {
            throw ValidationException::withMessages(['position_ids' => 'Ada jabatan yang tidak valid atau bukan milik sekolah ini.']);
        }

        DB::transaction(function () use ($person, $valid, $yearName) {
            $scope = fn ($q) => $q->when($yearName, fn ($qq) => $qq->where('year_name', $yearName));
            $current = $scope($person->positions())->pluck('position_id')->all();

            foreach (array_diff($current, $valid) as $removeId) {
                $scope($person->positions())->where('position_id', $removeId)->get()->each->delete();
            }

            foreach (array_diff($valid, $current) as $addId) {
                PersonPosition::create([
                    'position_id' => $addId,
                    'person_id' => $person->id,
                    'year_name' => $yearName,
                ]);
            }

            AuditLogger::record('masterdata.positions_synced', $person, ['positions' => $valid, 'year' => $yearName]);
        });
    }

    /**
     * Import satu baris CSV/uploader. Upsert per (school, type, identifier).
     * Return: created|updated.
     */
    public function importRow(string $type, array $row): string
    {
        $person = SchoolPerson::where('type', $type)
            ->where('identifier', trim((string) $row['nomor_induk']))
            ->first();

        $isNew = $person === null;
        $person ??= new SchoolPerson(['type' => $type]);

        // status dari file hanya diterima jika termasuk daftar yang diizinkan
        if (! empty($row['status']) && ! in_array($row['status'], self::allowedStatuses($type), true)) {
            unset($row['status']);
        }

        $this->save($person, $row);

        return $isNew ? 'created' : 'updated';
    }

    /**
     * Buat akun untuk person yang belum punya. Tidak membuat akun ganda:
     * jika email sudah terdaftar secara global, akun existing dipakai ulang.
     */
    public function generateAccount(SchoolPerson $person): array
    {
        if ($person->member_id && ($member = SchoolMember::find($person->member_id))) {
            return [$member->user, $member, false];
        }

        $school = School::findOrFail(Tenant::id());

        return DB::transaction(function () use ($person, $school) {
            $user = $person->email ? User::where('email', $person->email)->first() : null;
            $new = ! $user;

            if ($new) {
                $base = Str::limit(Str::slug($person->type === 'student' ? $person->identifier : $person->name, '.'), 20, '').'.'.$school->code;
                for ($username = $base, $i = 1; User::where('username', $username)->exists(); $i++) {
                    $username = $base.$i;
                }
                $user = new User([
                    'name' => $person->name,
                    'username' => $username,
                    'email' => $person->email ?: "{$username}@akun.invalid",
                    'password' => Hash::make(Str::random(40)),
                ]);
                $user->status = 'invited';
                $user->save();
            }

            $member = SchoolMember::where('school_id', $school->id)->where('user_id', $user->id)->where('role', $person->type)->first()
                ?? $school->members()->create([
                    'user_id' => $user->id,
                    'role' => $person->type,
                    'nis' => $person->type === 'student' ? $person->identifier : null,
                ]);

            $person->update(['member_id' => $member->id]);
            AuditLogger::record('masterdata.account_generated', $person, ['user_id' => $user->id, 'reused' => ! $new]);

            return [$user, $member, $new];
        });
    }
}
