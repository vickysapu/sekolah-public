<?php

use App\Models\AcademicTerm;
use App\Models\AttendanceRecord;
use App\Models\ClassSubject;
use App\Models\Classroom;
use App\Models\ClassroomEnrollment;
use App\Models\School;
use App\Models\Subject;
use App\Models\User;

it('analitik menghitung metrik akurat, terisolasi per sekolah, dan menolak akses siswa', function () {
    $schoolA = School::factory()->active()->create();
    $schoolB = School::factory()->active()->create();

    $adminA = User::factory()->create();
    $schoolA->members()->create(['user_id' => $adminA->id, 'role' => 'admin']);

    $studentAUser = User::factory()->create();
    $studentA = $schoolA->members()->create(['user_id' => $studentAUser->id, 'role' => 'student', 'nis' => '80001']);

    $termA = AcademicTerm::withoutGlobalScopes()->forceCreate([
        'school_id' => $schoolA->id, 'year_name' => '2026/2027', 'semester' => 1,
        'starts_on' => '2026-07-15', 'ends_on' => '2026-12-20', 'status' => 'active',
    ]);
    $classA = Classroom::withoutGlobalScopes()->forceCreate([
        'school_id' => $schoolA->id, 'year_name' => '2026/2027', 'name' => '7A', 'grade' => '7',
    ]);
    $subA = Subject::withoutGlobalScopes()->forceCreate([
        'school_id' => $schoolA->id, 'code' => 'MTK', 'name' => 'Matematika',
    ]);
    $csA = ClassSubject::withoutGlobalScopes()->forceCreate([
        'school_id' => $schoolA->id, 'classroom_id' => $classA->id, 'subject_id' => $subA->id,
    ]);
    ClassroomEnrollment::withoutGlobalScopes()->forceCreate([
        'school_id' => $schoolA->id, 'year_name' => '2026/2027', 'classroom_id' => $classA->id,
        'student_member_id' => $studentA->id, 'status' => 'active', 'joined_on' => '2026-07-15',
    ]);

    AttendanceRecord::withoutGlobalScopes()->forceCreate([
        'school_id' => $schoolA->id, 'academic_term_id' => $termA->id, 'class_subject_id' => $csA->id,
        'student_member_id' => $studentA->id, 'recorded_on' => '2026-08-01', 'status' => 'present',
    ]);
    AttendanceRecord::withoutGlobalScopes()->forceCreate([
        'school_id' => $schoolA->id, 'academic_term_id' => $termA->id, 'class_subject_id' => $csA->id,
        'student_member_id' => $studentA->id, 'recorded_on' => '2026-08-02', 'status' => 'absent',
    ]);

    // Data sekolah B tidak boleh masuk ke analitik sekolah A
    $studentBUser = User::factory()->create();
    $studentB = $schoolB->members()->create(['user_id' => $studentBUser->id, 'role' => 'student', 'nis' => '80002']);
    $classB = Classroom::withoutGlobalScopes()->forceCreate([
        'school_id' => $schoolB->id, 'year_name' => '2026/2027', 'name' => '7B', 'grade' => '7',
    ]);
    ClassroomEnrollment::withoutGlobalScopes()->forceCreate([
        'school_id' => $schoolB->id, 'year_name' => '2026/2027', 'classroom_id' => $classB->id,
        'student_member_id' => $studentB->id, 'status' => 'active', 'joined_on' => '2026-07-15',
    ]);

    // Siswa ditolak
    $this->actingAs($studentAUser)->get(route('school.analytics.index'))->assertForbidden();

    $this->flushSession();
    $this->actingAs($adminA)->get(route('school.analytics.index'))
        ->assertOk()
        ->assertInertia(fn ($p) => $p
            ->where('summary.active_students', 1)
            ->where('summary.attendance_rate', 50)
        );

    $this->actingAs($adminA)->get(route('school.analytics.export'))
        ->assertOk()
        ->assertHeader('content-type', 'text/csv; charset=UTF-8');
});
