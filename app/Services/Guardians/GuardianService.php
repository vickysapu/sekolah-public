<?php

namespace App\Services\Guardians;

use App\Models\SchoolMember;
use App\Models\StudentGuardian;
use App\Services\AuditLogger;
use App\Support\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GuardianService
{
    public function link(int $studentId, int $parentId, string $relation): StudentGuardian
    {
        return DB::transaction(function () use ($studentId, $parentId, $relation) {
            $student = $this->activeMember($studentId, 'student');
            $parent = $this->activeMember($parentId, 'parent');

            if (! $student || ! $parent) {
                throw ValidationException::withMessages(['student_member_id' => 'Murid atau orang tua tidak valid di sekolah ini.']);
            }

            $link = StudentGuardian::where('student_member_id', $student->id)
                ->where('parent_member_id', $parent->id)
                ->lockForUpdate()
                ->first();

            if ($link && $link->status !== 'revoked') {
                throw ValidationException::withMessages(['parent_member_id' => 'Relasi ini sudah ada.']);
            }

            $link ??= new StudentGuardian(['student_member_id' => $student->id, 'parent_member_id' => $parent->id]);
            $link->relation = $relation;
            $link->status = 'pending';
            $link->verified_by = null;
            $link->verified_at = null;
            $link->save();

            AuditLogger::record('guardian.linked', $link, ['relation' => $relation]);

            return $link;
        });
    }

    public function verify(StudentGuardian $link, int $adminUserId): void
    {
        $this->transition($link, ['pending'], 'verified', 'guardian.verified', $adminUserId);
    }

    public function revoke(StudentGuardian $link): void
    {
        $this->transition($link, ['pending', 'verified'], 'revoked', 'guardian.revoked', null);
    }

    /**
     * Daftar ID murid yang boleh dilihat orang tua ini. Dipakai Fase 12 (portal orang tua).
     * Hanya relasi verified, dan hanya jika keanggotaan orang tua masih aktif.
     */
    public static function verifiedStudentIds(SchoolMember $parent): array
    {
        if ($parent->role !== 'parent' || $parent->status !== 'active') {
            return [];
        }

        return StudentGuardian::withoutGlobalScopes()
            ->where('parent_member_id', $parent->id)
            ->where('status', 'verified')
            ->pluck('student_member_id')
            ->all();
    }

    protected function transition(StudentGuardian $link, array $from, string $to, string $action, ?int $by): void
    {
        DB::transaction(function () use ($link, $from, $to, $action, $by) {
            $link = StudentGuardian::whereKey($link->id)->lockForUpdate()->firstOrFail();

            if (! in_array($link->status, $from, true)) {
                throw ValidationException::withMessages(['status' => 'Perubahan status tidak diizinkan dari status saat ini.']);
            }

            $previous = $link->status;
            $link->status = $to;
            if ($to === 'verified') {
                $link->verified_by = $by;
                $link->verified_at = now();
            }
            $link->save();

            AuditLogger::record($action, $link, ['from' => $previous, 'to' => $to]);
        });
    }

    protected function activeMember(int $id, string $role): ?SchoolMember
    {
        return SchoolMember::where('school_id', Tenant::id())
            ->where('role', $role)
            ->where('status', 'active')
            ->find($id);
    }
}