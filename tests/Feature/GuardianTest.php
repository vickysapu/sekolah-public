<?php

use App\Models\AuditLog;
use App\Models\School;
use App\Models\SchoolMember;
use App\Models\StudentGuardian;
use App\Models\User;
use App\Services\Guardians\GuardianService;

function sekolahG(): array
{
    $school = School::factory()->active()->create();
    $admin = User::factory()->create();
    $school->members()->create(['user_id' => $admin->id, 'role' => 'admin']);

    return [$school, $admin];
}

function anggotaG(School $school, string $role): SchoolMember
{
    return $school->members()->create([
        'user_id' => User::factory()->create()->id,
        'role' => $role,
        'nis' => $role === 'student' ? (string) random_int(10000, 99999) : null,
    ]);
}

function tautkan(User $admin, SchoolMember $murid, SchoolMember $wali, string $relation = 'ibu')
{
    return test()->actingAs($admin)->post(route('school.guardians.store'), [
        'student_member_id' => $murid->id, 'parent_member_id' => $wali->id, 'relation' => $relation,
    ]);
}

it('admin menautkan wali: status pending dan tercatat di audit', function () {
    [$school, $admin] = sekolahG();
    $murid = anggotaG($school, 'student');
    $wali = anggotaG($school, 'parent');

    tautkan($admin, $murid, $wali)->assertSessionHasNoErrors();

    $g = StudentGuardian::withoutGlobalScopes()->first();
    expect($g->status)->toBe('pending')->and($g->school_id)->toBe($school->id);
    expect(AuditLog::where('action', 'guardian.linked')->exists())->toBeTrue();
});

it('relasi pending belum memberi akses, setelah verifikasi baru berlaku', function () {
    [$school, $admin] = sekolahG();
    $murid = anggotaG($school, 'student');
    $wali = anggotaG($school, 'parent');
    tautkan($admin, $murid, $wali);
    $g = StudentGuardian::withoutGlobalScopes()->first();

    expect(GuardianService::verifiedStudentIds($wali))->toBe([]);

    $this->actingAs($admin)->post(route('school.guardians.verify', $g->id))->assertSessionHasNoErrors();

    expect(GuardianService::verifiedStudentIds($wali))->toBe([$murid->id]);
    expect($g->fresh()->verified_by)->toBe($admin->id)->and($g->fresh()->verified_at)->not->toBeNull();
});

it('pencabutan berlaku segera dan relasi dapat ditautkan ulang sebagai pending', function () {
    [$school, $admin] = sekolahG();
    $murid = anggotaG($school, 'student');
    $wali = anggotaG($school, 'parent');
    tautkan($admin, $murid, $wali);
    $g = StudentGuardian::withoutGlobalScopes()->first();
    $this->actingAs($admin)->post(route('school.guardians.verify', $g->id));

    $this->actingAs($admin)->post(route('school.guardians.revoke', $g->id))->assertSessionHasNoErrors();
    expect(GuardianService::verifiedStudentIds($wali))->toBe([]);

    tautkan($admin, $murid, $wali)->assertSessionHasNoErrors();
    expect($g->fresh()->status)->toBe('pending')->and($g->fresh()->verified_at)->toBeNull();
    expect(StudentGuardian::withoutGlobalScopes()->count())->toBe(1);
});

it('satu orang tua banyak anak, satu anak banyak wali', function () {
    [$school, $admin] = sekolahG();
    [$m1, $m2] = [anggotaG($school, 'student'), anggotaG($school, 'student')];
    [$w1, $w2] = [anggotaG($school, 'parent'), anggotaG($school, 'parent')];

    tautkan($admin, $m1, $w1); tautkan($admin, $m2, $w1); tautkan($admin, $m1, $w2, 'wali');
    StudentGuardian::withoutGlobalScopes()->update(['status' => 'verified']);

    expect(GuardianService::verifiedStudentIds($w1))->toEqualCanonicalizing([$m1->id, $m2->id]);
    expect(GuardianService::verifiedStudentIds($w2))->toBe([$m1->id]);
});

it('menolak relasi ganda, role yang salah, dan relasi yang tidak dikenal', function () {
    [$school, $admin] = sekolahG();
    $murid = anggotaG($school, 'student');
    $wali = anggotaG($school, 'parent');
    $guru = anggotaG($school, 'teacher');

    tautkan($admin, $murid, $wali)->assertSessionHasNoErrors();
    tautkan($admin, $murid, $wali)->assertSessionHasErrors('parent_member_id');
    tautkan($admin, $murid, $guru)->assertSessionHasErrors('student_member_id');
    tautkan($admin, $guru, $wali)->assertSessionHasErrors('student_member_id');
    tautkan($admin, $murid, $wali, 'paman')->assertSessionHasErrors('relation');
    expect(StudentGuardian::withoutGlobalScopes()->count())->toBe(1);
});

it('anggota yang ditangguhkan tidak bisa ditautkan dan tidak memberi akses', function () {
    [$school, $admin] = sekolahG();
    $murid = anggotaG($school, 'student');
    $wali = anggotaG($school, 'parent');
    tautkan($admin, $murid, $wali);
    StudentGuardian::withoutGlobalScopes()->update(['status' => 'verified']);

    $wali->update(['status' => 'suspended']);

    expect(GuardianService::verifiedStudentIds($wali->fresh()))->toBe([]);
    $lain = anggotaG($school, 'student');
    tautkan($admin, $lain, $wali)->assertSessionHasErrors('student_member_id');
});

it('admin sekolah A tidak bisa menautkan anggota sekolah B', function () {
    [$a, $adminA] = sekolahG();
    [$b] = sekolahG();
    $muridA = anggotaG($a, 'student');
    $waliB = anggotaG($b, 'parent');

    tautkan($adminA, $muridA, $waliB)->assertSessionHasErrors('student_member_id');
    expect(StudentGuardian::withoutGlobalScopes()->count())->toBe(0);
});

it('admin sekolah A tidak bisa memverifikasi atau mencabut relasi sekolah B', function () {
    [, $adminA] = sekolahG();
    [$b, $adminB] = sekolahG();
    tautkan($adminB, anggotaG($b, 'student'), anggotaG($b, 'parent'));
    $milikB = StudentGuardian::withoutGlobalScopes()->first();

    $this->flushSession();
    $this->actingAs($adminA)->post(route('school.guardians.verify', $milikB->id))->assertNotFound();
    $this->actingAs($adminA)->post(route('school.guardians.revoke', $milikB->id))->assertNotFound();
    expect($milikB->fresh()->status)->toBe('pending');
});

it('relasi yang sudah dicabut tidak bisa diverifikasi', function () {
    [$school, $admin] = sekolahG();
    tautkan($admin, anggotaG($school, 'student'), anggotaG($school, 'parent'));
    $g = StudentGuardian::withoutGlobalScopes()->first();
    $this->actingAs($admin)->post(route('school.guardians.revoke', $g->id));

    $this->actingAs($admin)->post(route('school.guardians.verify', $g->id))->assertSessionHasErrors('status');
    expect($g->fresh()->status)->toBe('revoked');
});

it('guru, murid, dan orang tua tidak bisa mengelola wali', function () {
    [$school] = sekolahG();
    $murid = anggotaG($school, 'student');
    $wali = anggotaG($school, 'parent');

    foreach (['teacher', 'student', 'parent'] as $role) {
        $u = User::factory()->create();
        $school->members()->create(['user_id' => $u->id, 'role' => $role]);
        $this->flushSession();
        $this->actingAs($u)->get(route('school.guardians.index'))->assertForbidden();
        tautkan($u, $murid, $wali)->assertForbidden();
    }
    expect(StudentGuardian::withoutGlobalScopes()->count())->toBe(0);
});