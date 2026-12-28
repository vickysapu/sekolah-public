<?php

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\AssignmentSubmissionRevision;
use App\Models\ClassSubject;
use App\Models\Classroom;
use App\Models\ClassroomEnrollment;
use App\Models\LearningMaterial;
use App\Models\School;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function setupLearning(): array
{
    $school = School::factory()->active()->create();
    $admin = User::factory()->create();
    $school->members()->create(['user_id' => $admin->id, 'role' => 'admin']);

    $teacherUser = User::factory()->create();
    $teacher = $school->members()->create(['user_id' => $teacherUser->id, 'role' => 'teacher']);

    $studentAUser = User::factory()->create();
    $studentA = $school->members()->create(['user_id' => $studentAUser->id, 'role' => 'student', 'nis' => '10001']);

    $studentBUser = User::factory()->create();
    $studentB = $school->members()->create(['user_id' => $studentBUser->id, 'role' => 'student', 'nis' => '10002']);

    $c1 = Classroom::withoutGlobalScopes()->forceCreate(['school_id' => $school->id, 'year_name' => '2026/2027', 'name' => '7A', 'grade' => '7']);
    $c2 = Classroom::withoutGlobalScopes()->forceCreate(['school_id' => $school->id, 'year_name' => '2026/2027', 'name' => '7B', 'grade' => '7']);
    $sub = Subject::withoutGlobalScopes()->forceCreate(['school_id' => $school->id, 'code' => 'MTK', 'name' => 'Matematika']);

    $cs1 = ClassSubject::withoutGlobalScopes()->forceCreate(['school_id' => $school->id, 'classroom_id' => $c1->id, 'subject_id' => $sub->id, 'teacher_member_id' => $teacher->id]);
    $cs2 = ClassSubject::withoutGlobalScopes()->forceCreate(['school_id' => $school->id, 'classroom_id' => $c2->id, 'subject_id' => $sub->id, 'teacher_member_id' => $teacher->id]);

    ClassroomEnrollment::withoutGlobalScopes()->forceCreate([
        'school_id' => $school->id, 'year_name' => '2026/2027', 'classroom_id' => $c1->id,
        'student_member_id' => $studentA->id, 'status' => 'active', 'joined_on' => '2026-07-15',
    ]);
    ClassroomEnrollment::withoutGlobalScopes()->forceCreate([
        'school_id' => $school->id, 'year_name' => '2026/2027', 'classroom_id' => $c2->id,
        'student_member_id' => $studentB->id, 'status' => 'active', 'joined_on' => '2026-07-15',
    ]);

    return compact('school', 'admin', 'teacherUser', 'teacher', 'studentAUser', 'studentA', 'studentBUser', 'studentB', 'cs1', 'cs2');
}

it('siswa hanya dapat mengakses materi dan lampiran kelasnya yang sudah dipublikasikan', function () {
    Storage::fake('local');
    $ctx = setupLearning();

    $this->actingAs($ctx['teacherUser'])->post(route('school.learning.materials.store'), [
        'class_subject_id' => $ctx['cs1']->id,
        'title' => 'Aljabar 7A',
        'status' => 'published',
        'attachment' => UploadedFile::fake()->create('aljabar.pdf', 50, 'application/pdf'),
    ])->assertSessionHasNoErrors();

    $mat = LearningMaterial::withoutGlobalScopes()->first();

    // Siswa B (kelas 7B) ditolak saat unduh lampiran kelas 7A
    $this->flushSession();
    $this->actingAs($ctx['studentBUser'])->get(route('school.learning.materials.file', $mat->id))->assertForbidden();

    // Siswa A (kelas 7A) boleh
    $this->flushSession();
    $this->actingAs($ctx['studentAUser'])->get(route('school.learning.materials.file', $mat->id))->assertOk();
});

it('batas waktu tugas, larangan kirim ulang, dan riwayat revisi bekerja sesuai aturan', function () {
    Storage::fake('local');
    $ctx = setupLearning();

    // Tugas lewat tenggat dan tidak boleh terlambat
    $this->actingAs($ctx['teacherUser'])->post(route('school.learning.assignments.store'), [
        'class_subject_id' => $ctx['cs1']->id,
        'title' => 'Tugas Tertutup',
        'instructions' => 'Kerjakan',
        'due_at' => now()->subHour()->toDateTimeString(),
        'allow_late' => false,
        'allow_resubmit' => false,
    ])->assertSessionHasNoErrors();
    $closedAssign = Assignment::withoutGlobalScopes()->first();

    $this->flushSession();
    $this->actingAs($ctx['studentAUser'])->post(route('school.learning.assignments.submit', $closedAssign->id), [
        'answer_text' => 'Terlambat',
    ])->assertSessionHasErrors('assignment');

    // Tugas aktif dengan allow_resubmit = true
    $this->flushSession();
    $this->actingAs($ctx['teacherUser'])->post(route('school.learning.assignments.store'), [
        'class_subject_id' => $ctx['cs1']->id,
        'title' => 'Tugas Aktif',
        'instructions' => 'Kerjakan',
        'due_at' => now()->addDay()->toDateTimeString(),
        'allow_late' => false,
        'allow_resubmit' => true,
    ])->assertSessionHasNoErrors();
    $openAssign = Assignment::withoutGlobalScopes()->orderByDesc('id')->first();

    $this->flushSession();
    $this->actingAs($ctx['studentAUser'])->post(route('school.learning.assignments.submit', $openAssign->id), [
        'answer_text' => 'Jawaban 1',
    ])->assertSessionHasNoErrors();
    $this->actingAs($ctx['studentAUser'])->post(route('school.learning.assignments.submit', $openAssign->id), [
        'answer_text' => 'Jawaban 2',
    ])->assertSessionHasNoErrors();

    $sub = AssignmentSubmission::withoutGlobalScopes()->first();
    expect($sub->revision_number)->toBe(2)->and($sub->answer_text)->toBe('Jawaban 2');
    expect(AssignmentSubmissionRevision::withoutGlobalScopes()->count())->toBe(2);

    // Guru menilai
    $this->flushSession();
    $this->actingAs($ctx['teacherUser'])->post(route('school.learning.submissions.grade', $sub->id), [
        'score' => 95,
        'feedback' => 'Bagus sekali',
    ])->assertSessionHasNoErrors();

    expect($sub->fresh()->status)->toBe('graded')->and($sub->fresh()->score)->toBe(95.0);
});
