<?php

use App\Models\ClassSubject;
use App\Models\Classroom;
use App\Models\ClassroomEnrollment;
use App\Models\Exam;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\Question;
use App\Models\School;
use App\Models\Subject;
use App\Models\User;

function setupExamCtx(): array
{
    $school = School::factory()->active()->create();
    $teacherUser = User::factory()->create();
    $teacher = $school->members()->create(['user_id' => $teacherUser->id, 'role' => 'teacher']);

    $studentUser = User::factory()->create();
    $student = $school->members()->create(['user_id' => $studentUser->id, 'role' => 'student', 'nis' => '30001']);

    $classroom = Classroom::withoutGlobalScopes()->forceCreate(['school_id' => $school->id, 'year_name' => '2026/2027', 'name' => '8A', 'grade' => '8']);
    $subject = Subject::withoutGlobalScopes()->forceCreate(['school_id' => $school->id, 'code' => 'IPA', 'name' => 'IPA']);
    $cs = ClassSubject::withoutGlobalScopes()->forceCreate(['school_id' => $school->id, 'classroom_id' => $classroom->id, 'subject_id' => $subject->id, 'teacher_member_id' => $teacher->id]);

    ClassroomEnrollment::withoutGlobalScopes()->forceCreate([
        'school_id' => $school->id, 'year_name' => '2026/2027', 'classroom_id' => $classroom->id,
        'student_member_id' => $student->id, 'status' => 'active', 'joined_on' => '2026-07-15',
    ]);

    return compact('school', 'teacherUser', 'teacher', 'studentUser', 'student', 'subject', 'cs');
}

it('ujian memisahkan kunci jawaban, mendukung autosave, submit idempotent, dan penilaian otomatis + esai', function () {
    $ctx = setupExamCtx();

    $this->actingAs($ctx['teacherUser'])->post(route('school.exams.questions.store'), [
        'subject_id' => $ctx['subject']->id,
        'difficulty' => 'easy',
        'type' => 'multiple_choice',
        'prompt' => '2 + 2 = ?',
        'options' => ['3', '4', '5'],
        'correct_answer' => '4',
        'points' => 40,
    ])->assertSessionHasNoErrors();

    $this->actingAs($ctx['teacherUser'])->post(route('school.exams.questions.store'), [
        'subject_id' => $ctx['subject']->id,
        'difficulty' => 'medium',
        'type' => 'essay',
        'prompt' => 'Jelaskan fotosintesis.',
        'points' => 60,
    ])->assertSessionHasNoErrors();

    $qIds = Question::withoutGlobalScopes()->pluck('id')->all();
    $qMc = Question::withoutGlobalScopes()->where('type', 'multiple_choice')->first();
    $qEssay = Question::withoutGlobalScopes()->where('type', 'essay')->first();

    $this->actingAs($ctx['teacherUser'])->post(route('school.exams.store'), [
        'class_subject_id' => $ctx['cs']->id,
        'title' => 'UTS IPA',
        'starts_at' => now()->subMinutes(10)->toDateTimeString(),
        'ends_at' => now()->addHour()->toDateTimeString(),
        'duration_minutes' => 45,
        'randomize_questions' => true,
        'publish_results' => true,
        'question_ids' => $qIds,
    ])->assertSessionHasNoErrors();

    $exam = Exam::withoutGlobalScopes()->first();

    // Siswa mulai ujian -> kunci jawaban tidak dikirim ke Inertia props
    $this->flushSession();
    $this->actingAs($ctx['studentUser'])->get(route('school.exams.start', $exam->id))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('questions', 2)
            ->missing('questions.0.correct_answer')
            ->missing('questions.1.correct_answer')
        );

    $attempt = ExamAttempt::withoutGlobalScopes()->first();

    // Autosave
    $this->actingAs($ctx['studentUser'])->postJson(route('school.exams.autosave', $attempt->id), [
        'question_id' => $qMc->id,
        'answer_text' => '4',
    ])->assertOk()->assertJson(['saved' => true, 'version' => 1]);

    $this->actingAs($ctx['studentUser'])->postJson(route('school.exams.autosave', $attempt->id), [
        'question_id' => $qEssay->id,
        'answer_text' => 'Proses tumbuhan membuat makanan.',
    ])->assertOk();

    // Submit dua kali (idempotent)
    $this->actingAs($ctx['studentUser'])->post(route('school.exams.submit', $attempt->id))->assertRedirect();
    $this->actingAs($ctx['studentUser'])->post(route('school.exams.submit', $attempt->id))->assertRedirect();

    expect(ExamAttempt::withoutGlobalScopes()->count())->toBe(1);
    expect($attempt->fresh()->auto_score)->toBe(40.0)->and($attempt->fresh()->status)->toBe('submitted');

    // Autosave setelah submit ditolak
    $this->actingAs($ctx['studentUser'])->postJson(route('school.exams.autosave', $attempt->id), [
        'question_id' => $qMc->id,
        'answer_text' => '5',
    ])->assertUnprocessable();

    // Guru menilai esai
    $essayAnswer = ExamAnswer::withoutGlobalScopes()->where('question_id', $qEssay->id)->first();
    $this->flushSession();
    $this->actingAs($ctx['teacherUser'])->post(route('school.exams.essay.grade', $essayAnswer->id), [
        'score' => 50,
        'feedback' => 'Cukup jelas',
    ])->assertSessionHasNoErrors();

    expect($attempt->fresh()->manual_score)->toBe(50.0)
        ->and($attempt->fresh()->total_score)->toBe(90.0)
        ->and($attempt->fresh()->status)->toBe('graded');
});

it('autosave ditolak jika waktu server sudah melewati expires_at', function () {
    $ctx = setupExamCtx();

    $this->actingAs($ctx['teacherUser'])->post(route('school.exams.questions.store'), [
        'subject_id' => $ctx['subject']->id,
        'difficulty' => 'easy',
        'type' => 'true_false',
        'prompt' => 'Bumi bulat.',
        'correct_answer' => 'true',
        'points' => 10,
    ]);
    $q = Question::withoutGlobalScopes()->first();

    $this->actingAs($ctx['teacherUser'])->post(route('school.exams.store'), [
        'class_subject_id' => $ctx['cs']->id,
        'title' => 'Kuis Cepat',
        'starts_at' => now()->subMinutes(10)->toDateTimeString(),
        'ends_at' => now()->addHour()->toDateTimeString(),
        'duration_minutes' => 10,
        'question_ids' => [$q->id],
    ]);
    $exam = Exam::withoutGlobalScopes()->first();

    $this->flushSession();
    $this->actingAs($ctx['studentUser'])->get(route('school.exams.start', $exam->id))->assertOk();
    $attempt = ExamAttempt::withoutGlobalScopes()->first();
    $attempt->forceFill(['expires_at' => now()->subMinute()])->save();

    $this->actingAs($ctx['studentUser'])->postJson(route('school.exams.autosave', $attempt->id), [
        'question_id' => $q->id,
        'answer_text' => 'true',
    ])->assertUnprocessable();
});
