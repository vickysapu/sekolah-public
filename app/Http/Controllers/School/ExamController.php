<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\ClassSubject;
use App\Models\ClassroomEnrollment;
use App\Models\Exam;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\Question;
use App\Models\Subject;
use App\Services\Exam\ExamService;
use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ExamController extends Controller
{
    public function index(Request $request)
    {
        $member = $request->attributes->get('membership');
        $canManage = Permissions::route($member, 'school.exams.store');

        $csQuery = ClassSubject::with(['classroom:id,name,year_name', 'subject:id,name']);
        if ($member->role === 'teacher') {
            $csQuery->where('teacher_member_id', $member->id);
        } elseif ($member->role === 'student') {
            $classIds = ClassroomEnrollment::where('student_member_id', $member->id)
                ->where('status', 'active')->pluck('classroom_id')->all();
            $csQuery->whereIn('classroom_id', $classIds ?: [-1]);
        }
        $classSubjects = $csQuery->get();
        $csIds = $classSubjects->pluck('id')->all();

        $exams = Exam::whereIn('class_subject_id', $csIds ?: [-1])
            ->when(! $canManage, fn ($q) => $q->whereIn('status', ['published', 'closed']))
            ->with([
                'classSubject.classroom:id,name',
                'classSubject.subject:id,name',
                'attempts' => fn ($q) => $member->role === 'student'
                    ? $q->where('student_member_id', $member->id)
                    : $q->with('student.user:id,name', 'answers.question:id,type,prompt,points'),
            ])
            ->orderByDesc('id')->limit(100)->get()
            ->map(fn ($e) => [
                'id' => $e->id,
                'title' => $e->title,
                'classroom' => $e->classSubject->classroom->name,
                'subject' => $e->classSubject->subject->name,
                'starts_at' => $e->starts_at->toDateTimeString(),
                'ends_at' => $e->ends_at->toDateTimeString(),
                'duration_minutes' => $e->duration_minutes,
                'status' => $e->status,
                'publish_results' => $e->publish_results,
                'attempts' => $e->attempts->map(fn ($a) => [
                    'id' => $a->id,
                    'student_name' => $a->student?->user?->name,
                    'status' => $a->status,
                    'total_score' => ($canManage || $e->publish_results) ? $a->total_score : null,
                    'essay_answers' => $canManage ? $a->answers->filter(fn ($ans) => $ans->question->type === 'essay')->map(fn ($ans) => [
                        'id' => $ans->id,
                        'prompt' => $ans->question->prompt,
                        'answer_text' => $ans->answer_text,
                        'score' => $ans->score,
                        'max_points' => $ans->question->points,
                    ])->values() : [],
                ])->values(),
            ]);

        return Inertia::render('School/Exams/Index', [
            'canManage' => $canManage,
            'isStudent' => $member->role === 'student',
            'questions' => $canManage ? Question::orderByDesc('id')->limit(200)
                ->get(['id', 'subject_id', 'topic', 'type', 'difficulty', 'prompt', 'points']) : [],
            'classSubjects' => $classSubjects->map(fn ($cs) => [
                'id' => $cs->id,
                'subject_id' => $cs->subject_id,
                'label' => "{$cs->classroom->year_name} · {$cs->classroom->name} — {$cs->subject->name}",
            ])->values(),
            'exams' => $exams,
        ]);
    }
    
    public function questionBank()
    {
        return Inertia::render('School/Exams/QuestionBank', [
            'subjects' => Subject::orderBy('name')->get(['id', 'name']),
            'questions' => Question::with('subject:id,name')->orderByDesc('id')->limit(200)->get()
                ->map(fn ($q) => [
                    'id' => $q->id,
                    'subject' => $q->subject->name,
                    'topic' => $q->topic,
                    'type' => $q->type,
                    'difficulty' => $q->difficulty,
                    'prompt' => $q->prompt,
                    'options' => $q->options,
                    'correct_answer' => $q->correct_answer,
                    'points' => $q->points,
                ]),
        ]);
    }

    public function storeQuestion(Request $request, ExamService $service)
    {
        $data = $request->validate([
            'subject_id' => ['required', 'integer'],
            'topic' => ['nullable', 'string', 'max:120'],
            'difficulty' => ['required', Rule::in(Question::DIFFICULTIES)],
            'type' => ['required', Rule::in(Question::TYPES)],
            'prompt' => ['required', 'string'],
            'options' => ['nullable', 'array'],
            'correct_answer' => ['nullable', 'string'],
            'points' => ['required', 'numeric', 'min:0.5', 'max:1000'],
        ]);

        $service->createQuestion($data, $request->user()->id);

        return back()->with('status', 'Soal ditambahkan ke bank soal.');
    }

    public function storeExam(Request $request, ExamService $service)
    {
        $member = $request->attributes->get('membership');
        $data = $request->validate([
            'class_subject_id' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:200'],
            'instructions' => ['nullable', 'string'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:480'],
            'randomize_questions' => ['boolean'],
            'publish_results' => ['boolean'],
            'status' => ['sometimes', Rule::in(['draft', 'published', 'closed'])],
            'question_ids' => ['required', 'array', 'min:1'],
            'question_ids.*' => ['integer'],
        ]);

        $service->createExam($member, $data, $data['question_ids'], $request->user()->id);

        return back()->with('status', 'Ujian berhasil dibuat.');
    }

    public function start(int $id, Request $request, ExamService $service)
    {
        $member = $request->attributes->get('membership');
        abort_unless($member->role === 'student', 403);

        $exam = Exam::findOrFail($id);
        $attempt = $service->startOrResumeAttempt($member, $exam);

        $questionsById = $exam->questions()->get()->keyBy('id');
        $orderedQuestions = collect($attempt->question_order)
            ->map(fn ($qid) => $questionsById->get($qid))
            ->filter()
            ->map(fn ($q) => [
                'id' => $q->id,
                'type' => $q->type,
                'prompt' => $q->prompt,
                'options' => $q->options,
                'points' => $q->pivot->points ?? $q->points,
            ])->values();

        $answers = $attempt->answers()->pluck('answer_text', 'question_id');

        return Inertia::render('School/Exams/Take', [
            'exam' => [
                'id' => $exam->id,
                'title' => $exam->title,
                'instructions' => $exam->instructions,
                'publish_results' => $exam->publish_results,
            ],
            'attempt' => [
                'id' => $attempt->id,
                'status' => $attempt->status,
                'expires_at' => $attempt->expires_at->toIso8601String(),
                'total_score' => $exam->publish_results && $attempt->status !== 'in_progress' ? $attempt->total_score : null,
            ],
            'questions' => $orderedQuestions,
            'answers' => $answers,
        ]);
    }

    public function autosave(int $attemptId, Request $request, ExamService $service)
    {
        $member = $request->attributes->get('membership');
        abort_unless($member->role === 'student', 403);

        $attempt = ExamAttempt::findOrFail($attemptId);
        $data = $request->validate([
            'question_id' => ['required', 'integer'],
            'answer_text' => ['nullable', 'string'],
            'version' => ['nullable', 'integer', 'min:1'],
        ]);

        $answer = $service->autosaveAnswer(
            $member,
            $attempt,
            $data['question_id'],
            $data['answer_text'] ?? null,
            $data['version'] ?? null
        );

        return response()->json(['saved' => true, 'version' => $answer->version]);
    }

    public function submit(int $attemptId, Request $request, ExamService $service)
    {
        $member = $request->attributes->get('membership');
        abort_unless($member->role === 'student', 403);

        $attempt = ExamAttempt::findOrFail($attemptId);
        $service->submitAttempt($member, $attempt);

        return redirect()->route('school.exams.index')->with('status', 'Ujian berhasil dikumpulkan.');
    }

    public function gradeEssay(int $answerId, Request $request, ExamService $service)
    {
        $member = $request->attributes->get('membership');
        $answer = ExamAnswer::findOrFail($answerId);
        $data = $request->validate([
            'score' => ['required', 'numeric', 'min:0'],
            'feedback' => ['nullable', 'string', 'max:1000'],
        ]);

        $service->gradeEssayAnswer($member, $answer, (float) $data['score'], $data['feedback'] ?? null);

        return back()->with('status', 'Nilai esai disimpan.');
    }
}
