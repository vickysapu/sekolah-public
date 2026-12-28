<?php

namespace App\Services\Exam;

use App\Models\ClassSubject;
use App\Models\ClassroomEnrollment;
use App\Models\Exam;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\Question;
use App\Models\SchoolMember;
use App\Models\Subject;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExamService
{
    public function createQuestion(array $data, int $userId): Question
    {
        $subject = Subject::findOrFail($data['subject_id']);

        $question = Question::create([
            'subject_id' => $subject->id,
            'topic' => $data['topic'] ?? null,
            'difficulty' => $data['difficulty'] ?? 'medium',
            'type' => $data['type'],
            'prompt' => $data['prompt'],
            'options' => $data['options'] ?? null,
            'correct_answer' => $data['correct_answer'] ?? null,
            'points' => $data['points'] ?? 10,
            'created_by' => $userId,
        ]);

        AuditLogger::record('exam.question_created', $question, ['type' => $question->type]);

        return $question;
    }

    public function createExam(SchoolMember $actor, array $data, array $questionIds, int $userId): Exam
    {
        return DB::transaction(function () use ($actor, $data, $questionIds, $userId) {
            $cs = ClassSubject::findOrFail($data['class_subject_id']);
            if ($actor->role !== 'admin' && $cs->teacher_member_id !== $actor->id) {
                abort(403, 'Anda tidak ditugaskan pada mata pelajaran ini.');
            }

            $questions = Question::whereIn('id', $questionIds)->get();
            if ($questions->count() !== count(array_unique($questionIds)) || $questions->isEmpty()) {
                throw ValidationException::withMessages(['question_ids' => 'Pilih minimal satu soal yang valid di sekolah ini.']);
            }

            $exam = Exam::create([
                'class_subject_id' => $cs->id,
                'title' => $data['title'],
                'instructions' => $data['instructions'] ?? null,
                'starts_at' => $data['starts_at'],
                'ends_at' => $data['ends_at'],
                'duration_minutes' => $data['duration_minutes'],
                'randomize_questions' => (bool) ($data['randomize_questions'] ?? false),
                'status' => $data['status'] ?? 'published',
                'publish_results' => (bool) ($data['publish_results'] ?? false),
                'created_by' => $userId,
            ]);

            $sync = [];
            foreach ($questions->values() as $idx => $q) {
                $sync[$q->id] = ['sort_order' => $idx + 1, 'points' => $q->points];
            }
            $exam->questions()->sync($sync);

            AuditLogger::record('exam.created', $exam, ['questions' => count($sync)]);

            return $exam;
        });
    }

    public function startOrResumeAttempt(SchoolMember $student, Exam $exam): ExamAttempt
    {
        return DB::transaction(function () use ($student, $exam) {
            $exam = Exam::with(['classSubject', 'questions'])->lockForUpdate()->findOrFail($exam->id);

            $enrolled = ClassroomEnrollment::where('student_member_id', $student->id)
                ->where('classroom_id', $exam->classSubject->classroom_id)
                ->where('status', 'active')
                ->exists();
            abort_unless($enrolled, 403, 'Anda tidak terdaftar di kelas ujian ini.');

            $existing = ExamAttempt::where('exam_id', $exam->id)
                ->where('student_member_id', $student->id)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                return $existing;
            }

            if ($exam->status !== 'published') {
                throw ValidationException::withMessages(['exam' => 'Ujian belum dibuka.']);
            }

            $now = now();
            if ($now->lt($exam->starts_at) || $now->gt($exam->ends_at)) {
                throw ValidationException::withMessages(['exam' => 'Ujian di luar jadwal yang ditentukan.']);
            }

            $order = $exam->questions->pluck('id')->all();
            if ($exam->randomize_questions) {
                shuffle($order);
            }

            $durationEnd = $now->copy()->addMinutes($exam->duration_minutes);
            $expiresAt = $durationEnd->lt($exam->ends_at) ? $durationEnd : $exam->ends_at;

            $attempt = ExamAttempt::create([
                'exam_id' => $exam->id,
                'student_member_id' => $student->id,
                'question_order' => $order,
                'started_at' => $now,
                'expires_at' => $expiresAt,
                'status' => 'in_progress',
            ]);

            AuditLogger::record('exam.attempt_started', $attempt, ['exam_id' => $exam->id]);

            return $attempt;
        });
    }

    public function autosaveAnswer(SchoolMember $student, ExamAttempt $attempt, int $questionId, ?string $answerText, ?int $clientVersion = null): ExamAnswer
    {
        return DB::transaction(function () use ($student, $attempt, $questionId, $answerText, $clientVersion) {
            $attempt = ExamAttempt::lockForUpdate()->findOrFail($attempt->id);
            abort_unless($attempt->student_member_id === $student->id, 403);

            if ($attempt->status !== 'in_progress') {
                throw ValidationException::withMessages(['attempt' => 'Ujian sudah dikumpulkan dan tidak dapat diubah.']);
            }

            if (now()->gt($attempt->expires_at)) {
                throw ValidationException::withMessages(['attempt' => 'Waktu ujian telah habis (validasi server).']);
            }

            if (! in_array($questionId, $attempt->question_order, true)) {
                abort(404);
            }

            $answer = ExamAnswer::where('attempt_id', $attempt->id)
                ->where('question_id', $questionId)
                ->lockForUpdate()
                ->first();

            if ($answer && $clientVersion !== null && $clientVersion < $answer->version) {
                return $answer; // abaikan update usang tanpa menimpa versi lebih baru
            }

            if (! $answer) {
                return ExamAnswer::create([
                    'attempt_id' => $attempt->id,
                    'question_id' => $questionId,
                    'answer_text' => $answerText,
                    'version' => 1,
                ]);
            }

            $answer->answer_text = $answerText;
            $answer->version = $answer->version + 1;
            $answer->save();

            return $answer;
        });
    }

    public function submitAttempt(SchoolMember $student, ExamAttempt $attempt): ExamAttempt
    {
        return DB::transaction(function () use ($student, $attempt) {
            $attempt = ExamAttempt::with(['exam.questions', 'answers'])->lockForUpdate()->findOrFail($attempt->id);
            abort_unless($attempt->student_member_id === $student->id, 403);

            // Idempotent: jika sudah disubmit/dinilai, langsung kembalikan tanpa hitung ulang
            if ($attempt->status !== 'in_progress') {
                return $attempt;
            }

            $answersByQ = $attempt->answers->keyBy('question_id');
            $autoScore = 0.0;
            $hasEssay = false;

            foreach ($attempt->exam->questions as $question) {
                $points = (float) ($question->pivot->points ?? $question->points);
                $ans = $answersByQ->get($question->id);

                if ($question->type === 'essay') {
                    $hasEssay = true;
                    continue;
                }

                $submitted = mb_strtolower(trim((string) ($ans?->answer_text ?? '')));
                $expected = mb_strtolower(trim((string) ($question->correct_answer ?? '')));
                $correct = $submitted !== '' && $submitted === $expected;
                $score = $correct ? $points : 0.0;
                $autoScore += $score;

                if ($ans) {
                    $ans->is_correct = $correct;
                    $ans->score = $score;
                    $ans->save();
                } else {
                    ExamAnswer::create([
                        'attempt_id' => $attempt->id,
                        'question_id' => $question->id,
                        'answer_text' => null,
                        'is_correct' => false,
                        'score' => 0,
                        'version' => 1,
                    ]);
                }
            }

            $attempt->auto_score = $autoScore;
            $attempt->total_score = $autoScore + (float) $attempt->manual_score;
            $attempt->submitted_at = now();
            $attempt->status = $hasEssay ? 'submitted' : 'graded';
            $attempt->save();

            AuditLogger::record('exam.attempt_submitted', $attempt, [
                'auto_score' => $autoScore,
                'status' => $attempt->status,
            ]);

            return $attempt;
        });
    }

    public function gradeEssayAnswer(SchoolMember $actor, ExamAnswer $answer, float $score, ?string $feedback): ExamAttempt
    {
        return DB::transaction(function () use ($actor, $answer, $score, $feedback) {
            $answer = ExamAnswer::with(['attempt.exam.classSubject', 'question'])->lockForUpdate()->findOrFail($answer->id);
            $cs = $answer->attempt->exam->classSubject;

            if ($actor->role !== 'admin' && $cs->teacher_member_id !== $actor->id) {
                abort(403);
            }

            $maxPoints = (float) $answer->question->points;
            if ($score < 0 || $score > $maxPoints) {
                throw ValidationException::withMessages(['score' => "Skor esai harus antara 0 dan {$maxPoints}."]);
            }

            $answer->score = $score;
            $answer->feedback = $feedback;
            $answer->save();

            $attempt = ExamAttempt::with('answers.question')->lockForUpdate()->findOrFail($answer->attempt_id);
            $manualTotal = $attempt->answers
                ->filter(fn ($a) => $a->question->type === 'essay')
                ->sum(fn ($a) => (float) ($a->score ?? 0));

            $attempt->manual_score = $manualTotal;
            $attempt->total_score = (float) $attempt->auto_score + $manualTotal;
            $attempt->status = 'graded';
            $attempt->save();

            AuditLogger::record('exam.essay_graded', $attempt, ['answer_id' => $answer->id, 'score' => $score]);

            return $attempt;
        });
    }
}
