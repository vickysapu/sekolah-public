<?php

use App\Models\School;
use App\Models\User;
use App\Support\Permissions;

function anggotaHak(School $school, string $role): array
{
    $user = User::factory()->create();
    $member = $school->members()->create(['user_id' => $user->id, 'role' => $role]);

    return [$user, $member];
}

it('admin mencabut hak akses guru dan hanya berlaku di sekolahnya', function () {
    $a = School::factory()->active()->create();
    $b = School::factory()->active()->create();
    [$admin] = anggotaHak($a, 'admin');
    [$guruA, $memberA] = anggotaHak($a, 'teacher');
    [, $memberB] = anggotaHak($b, 'teacher');

    $this->actingAs($admin)->put(route('school.permissions.update'), [
        'permissions' => ['teacher' => ['materials.view'], 'student' => [], 'parent' => []],
    ])->assertSessionHasNoErrors();

    expect(Permissions::allows($memberA->fresh(), 'library.view'))->toBeFalse()
        ->and(Permissions::allows($memberB->fresh(), 'library.view'))->toBeTrue();

    $this->flushSession();
    $this->actingAs($guruA)->get(route('school.library.index'))->assertForbidden();
});

it('hak sensitif tidak bisa diberikan dan non-admin tidak bisa membuka halaman', function () {
    $school = School::factory()->active()->create();
    [$admin] = anggotaHak($school, 'admin');
    [$guru] = anggotaHak($school, 'teacher');

    $this->actingAs($admin)->put(route('school.permissions.update'), [
        'permissions' => ['teacher' => ['accounts.manage'], 'student' => [], 'parent' => []],
    ])->assertSessionHasErrors('permissions.teacher.0');

    $this->flushSession();
    $this->actingAs($guru)->get(route('school.permissions.index'))->assertForbidden();
});

it('halaman pembelajaran, ujian, dan nilai bisa dibuka guru', function () {
    $school = School::factory()->active()->create();
    [$guru] = anggotaHak($school, 'teacher');

    foreach (['school.learning.index', 'school.exams.index', 'school.grades.index'] as $name) {
        $this->actingAs($guru)->get(route($name))->assertOk();
    }
});
