<?php

use App\Models\AcademicTerm;
use App\Models\AuditLog;
use App\Models\ClassSubject;
use App\Models\Classroom;
use App\Models\ClassroomEnrollment;
use App\Models\GradeComponent;
use App\Models\GradeCorrectionLog;
use App\Models\ReportCard;
use App\Models\School;
use App\Models\StudentGrade;
use App\Models\Subject;
use App\Models\User;
use App\Services\Academic\AcademicManagementService;

function setupMgmt(): array
{
    $school = School::factory()->active()->create();
    $admin = User::factory()->create();
    $school->members()->create(['user_id' => $admin->id, 'role' => 'admin']);

    $teacherUser = User::factory()->create();
    $teacher = $school->members()->create(['user_id' => $teacherUser->id, 'role' => 'teacher']);

    $studentUser = User::factory()->create();
    $student = $school->members()->create(['user_id' => $studentUser->id, 'role' => 'student', 'nis' => '40001']);

    $term = AcademicTerm::withoutGlobalScopes()->forceCreate([
        'school_id' => $school->id, 'year_name' => '2026/2027', 'semester' => 1,
        'starts_on' => '2026-07-15', 'ends_on' => '2026-12-20', 'status' => 'active',
    ]);
    $classroom = Classroom::withoutGlobalScopes()->forceCreate([
        'school_id' => $school->id, 'year_name' => '2026/2027', 'name' => '9A', 'grade' => '9',
    ]);
    $subject = Subject::withoutGlobalScopes()->forceCreate([
        'school_id' => $school->id, 'code' => 'BIN', 'name' => 'Bahasa Indonesia',
    ]);
    $cs = ClassSubject::withoutGlobalScopes()->forceCreate([
        'school_id' => $school->id, 'classroom_id' => $classroom->id, 'subject_id' => $subject->id, 'teacher_member_id' => $teacher->id,
    ]);
    ClassroomEnrollment::withoutGlobalScopes()->forceCreate([
        'school_id' => $school->id, 'year_name' => '2026/2027', 'classroom_id' => $classroom->id,
        'student_member_id' => $student->id, 'status' => 'active', 'joined_on' => '2026-07-15',
    ]);

    return compact('school', 'admin', 'teacherUser', 'teacher', 'studentUser', 'student', 'term', 'classroom', 'cs');
}

it('formula nilai berbobot, penguncian publikasi, koreksi beraudit, dan ekspor raport PDF bekerja benar', function () {
    $ctx = setupMgmt();

    // Absensi
    $this->actingAs($ctx['teacherUser'])->post(route('school.grades.attendance.store'), [
        'academic_term_id' => $ctx['term']->id,
        'class_subject_id' => $ctx['cs']->id,
        'student_member_id' => $ctx['student']->id,
        'recorded_on' => '2026-08-01',
        'status' => 'present',
    ])->assertSessionHasNoErrors();

    // Komponen 40% dan 60%
    $this->actingAs($ctx['teacherUser'])->post(route('school.grades.components.store'), [
        'academic_term_id' => $ctx['term']->id, 'class_subject_id' => $ctx['cs']->id, 'name' => 'Tugas', 'weight' => 40,
    ])->assertSessionHasNoErrors();
    $this->actingAs($ctx['teacherUser'])->post(route('school.grades.components.store'), [
        'academic_term_id' => $ctx['term']->id, 'class_subject_id' => $ctx['cs']->id, 'name' => 'UAS', 'weight' => 60,
    ])->assertSessionHasNoErrors();

    // Bobot > 100 ditolak
    $this->actingAs($ctx['teacherUser'])->post(route('school.grades.components.store'), [
        'academic_term_id' => $ctx['term']->id, 'class_subject_id' => $ctx['cs']->id, 'name' => 'Extra', 'weight' => 10,
    ])->assertSessionHasErrors('weight');

    $c1 = GradeComponent::withoutGlobalScopes()->where('name', 'Tugas')->first();
    $c2 = GradeComponent::withoutGlobalScopes()->where('name', 'UAS')->first();

    $this->actingAs($ctx['teacherUser'])->post(route('school.grades.store'), [
        'grade_component_id' => $c1->id, 'student_member_id' => $ctx['student']->id, 'score' => 80,
    ])->assertSessionHasNoErrors();
    $this->actingAs($ctx['teacherUser'])->post(route('school.grades.store'), [
        'grade_component_id' => $c2->id, 'student_member_id' => $ctx['student']->id, 'score' => 90,
    ])->assertSessionHasNoErrors();

    // Publikasikan nilai -> terkunci
    $this->actingAs($ctx['teacherUser'])->post(route('school.grades.publish'), [
        'academic_term_id' => $ctx['term']->id, 'class_subject_id' => $ctx['cs']->id,
    ])->assertSessionHasNoErrors();

    $this->actingAs($ctx['teacherUser'])->post(route('school.grades.store'), [
        'grade_component_id' => $c2->id, 'student_member_id' => $ctx['student']->id, 'score' => 95,
    ])->assertSessionHasErrors('grade');

    // Guru tidak bisa koreksi nilai terpublikasi (hanya admin dengan grades.correct)
    $gradeUas = StudentGrade::withoutGlobalScopes()->where('grade_component_id', $c2->id)->first();
    $this->actingAs($ctx['teacherUser'])->post(route('school.grades.correct', $gradeUas->id), [
        'score' => 95, 'reason' => 'Salah input',
    ])->assertForbidden();

    $this->flushSession();
    $this->actingAs($ctx['admin'])->post(route('school.grades.correct', $gradeUas->id), [
        'score' => 95, 'reason' => 'Revisi nilai UAS sesuai lembar jawaban',
    ])->assertSessionHasNoErrors();

    expect(GradeCorrectionLog::withoutGlobalScopes()->count())->toBe(1);
    expect(AuditLog::where('action', 'grades.corrected')->exists())->toBeTrue();

    // Generate & publish raport: (80*40 + 95*60) / 100 = (3200 + 5700) / 100 = 89.0
    $this->actingAs($ctx['admin'])->post(route('school.grades.report.generate'), [
        'academic_term_id' => $ctx['term']->id,
        'classroom_id' => $ctx['classroom']->id,
        'student_member_id' => $ctx['student']->id,
        'teacher_note' => 'Pertahankan prestasi',
        'publish' => true,
    ])->assertSessionHasNoErrors();

    $card = ReportCard::withoutGlobalScopes()->first();
    expect($card->final_average)->toBe(89.0)->and($card->status)->toBe('published');

    // Siswa dapat mengunduh raport PDF miliknya
    $this->flushSession();
    $this->actingAs($ctx['studentUser'])->get(route('school.grades.report.pdf', $card->id))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
});
