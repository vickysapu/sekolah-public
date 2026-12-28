<?php

use App\Models\AcademicTerm;
use App\Models\AuditLog;
use App\Models\Classroom;
use App\Models\ReportCard;
use App\Models\School;
use App\Models\StudentGuardian;
use App\Models\User;

it('orang tua hanya dapat melihat dan mengunduh raport anak yang relasinya terverifikasi', function () {
    $school = School::factory()->active()->create();
    $parentUser = User::factory()->create();
    $parent = $school->members()->create(['user_id' => $parentUser->id, 'role' => 'parent']);

    $childVerifiedUser = User::factory()->create();
    $childVerified = $school->members()->create(['user_id' => $childVerifiedUser->id, 'role' => 'student', 'nis' => '50001']);

    $childUnverifiedUser = User::factory()->create();
    $childUnverified = $school->members()->create(['user_id' => $childUnverifiedUser->id, 'role' => 'student', 'nis' => '50002']);

    StudentGuardian::withoutGlobalScopes()->forceCreate([
        'school_id' => $school->id, 'student_member_id' => $childVerified->id, 'parent_member_id' => $parent->id,
        'relation' => 'ibu', 'status' => 'verified',
    ]);
    StudentGuardian::withoutGlobalScopes()->forceCreate([
        'school_id' => $school->id, 'student_member_id' => $childUnverified->id, 'parent_member_id' => $parent->id,
        'relation' => 'ibu', 'status' => 'pending',
    ]);

    $term = AcademicTerm::withoutGlobalScopes()->forceCreate([
        'school_id' => $school->id, 'year_name' => '2026/2027', 'semester' => 1,
        'starts_on' => '2026-07-15', 'ends_on' => '2026-12-20', 'status' => 'active',
    ]);
    $classroom = Classroom::withoutGlobalScopes()->forceCreate([
        'school_id' => $school->id, 'year_name' => '2026/2027', 'name' => '7A', 'grade' => '7',
    ]);

    $cardVerified = ReportCard::withoutGlobalScopes()->forceCreate([
        'school_id' => $school->id, 'academic_term_id' => $term->id, 'classroom_id' => $classroom->id,
        'student_member_id' => $childVerified->id, 'attendance_summary' => ['present' => 10],
        'subject_grades' => [['subject_code' => 'MTK', 'subject_name' => 'Matematika', 'final_score' => 90]],
        'final_average' => 90, 'status' => 'published',
    ]);

    $cardUnverified = ReportCard::withoutGlobalScopes()->forceCreate([
        'school_id' => $school->id, 'academic_term_id' => $term->id, 'classroom_id' => $classroom->id,
        'student_member_id' => $childUnverified->id, 'attendance_summary' => ['present' => 8],
        'subject_grades' => [], 'final_average' => 80, 'status' => 'published',
    ]);

    $this->actingAs($parentUser)->get(route('school.parent.index'))->assertOk()
        ->assertInertia(fn ($p) => $p->has('children', 1)->where('selectedId', $childVerified->id));

    // IDOR: akses anak yang statusnya masih pending ditolak 403
    $this->actingAs($parentUser)->get(route('school.parent.index', ['student_id' => $childUnverified->id]))->assertForbidden();
    $this->actingAs($parentUser)->get(route('school.parent.report.pdf', $cardUnverified->id))->assertForbidden();

    // Akses raport anak terverifikasi berhasil
    $this->actingAs($parentUser)->get(route('school.parent.report.pdf', $cardVerified->id))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    expect(AuditLog::where('action', 'parent_portal.viewed')->exists())->toBeTrue();
});
