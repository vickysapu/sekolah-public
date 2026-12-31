<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\ClassSubject;
use App\Models\LearningMaterial;
use App\Services\Learning\LearningService;
use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class LearningController extends Controller
{
    public function index(Request $request, LearningService $service)
    {
        [$member, $canManage, $classSubjects] = $this->learningContext($request, $service);

        $materials = LearningMaterial::whereIn('class_subject_id', $classSubjects->pluck('id')->all() ?: [-1])
            ->with('classSubject.classroom:id,name', 'classSubject.subject:id,name')
            ->orderByDesc('id')->limit(100)->get()
            ->filter(fn ($m) => $canManage || $m->isVisibleToStudent())
            ->values()
            ->map(fn ($m) => [
                'id' => $m->id,
                'title' => $m->title,
                'topic' => $m->topic,
                'content' => $m->content,
                'status' => $m->status,
                'classroom' => $m->classSubject->classroom->name,
                'subject' => $m->classSubject->subject->name,
                'attachment_url' => $m->attachment_path ? route('school.learning.materials.file', $m->id) : null,
            ]);

        return Inertia::render('School/Learning/Materials', [
            'canManage' => $canManage,
            'classSubjects' => $this->classSubjectOptions($classSubjects),
            'materials' => $materials,
        ]);
    }

    /** Fitur tugas */
    public function assignments(Request $request, LearningService $service)
    {
        [$member, $canManage, $classSubjects] = $this->learningContext($request, $service);

        $assignments = Assignment::whereIn('class_subject_id', $classSubjects->pluck('id')->all() ?: [-1])
            ->when(! $canManage, fn ($q) => $q->whereIn('status', ['published', 'closed']))
            ->with([
                'classSubject.classroom:id,name',
                'classSubject.subject:id,name',
                'submissions' => fn ($q) => $member->role === 'student'
                    ? $q->where('student_member_id', $member->id)
                    : $q->with('student.user:id,name'),
            ])
            ->orderByDesc('id')->limit(100)->get()
            ->map(fn ($a) => [
                'id' => $a->id,
                'title' => $a->title,
                'instructions' => $a->instructions,
                'rubric' => $a->rubric,
                'max_score' => $a->max_score,
                'due_at' => $a->due_at->toDateTimeString(),
                'classroom' => $a->classSubject->classroom->name,
                'subject' => $a->classSubject->subject->name,
                'submissions' => $a->submissions->map(fn ($s) => [
                    'id' => $s->id,
                    'student_name' => $s->student?->user?->name,
                    'answer_text' => $s->answer_text,
                    'status' => $s->status,
                    'is_late' => $s->is_late,
                    'revision_number' => $s->revision_number,
                    'score' => $s->score,
                    'feedback' => $s->feedback,
                    'file_url' => $s->file_path ? route('school.learning.submissions.file', $s->id) : null,
                ])->values(),
            ]);

        return Inertia::render('School/Learning/Assignments', [
            'canManage' => $canManage,
            'isStudent' => $member->role === 'student',
            'classSubjects' => $this->classSubjectOptions($classSubjects),
            'assignments' => $assignments,
        ]);
    }

    private function learningContext(Request $request, LearningService $service): array
    {
        $member = $request->attributes->get('membership');
        $query = ClassSubject::with(['classroom:id,name,year_name', 'subject:id,name']);

        if ($member->role === 'teacher') {
            $query->where('teacher_member_id', $member->id);
        } elseif ($member->role === 'student') {
            $query->whereIn('classroom_id', $service->studentClassroomIds($member) ?: [-1]);
        }

        return [$member, Permissions::route($member, 'school.learning.materials.store'), $query->get()];
    }

    private function classSubjectOptions($classSubjects)
    {
        return $classSubjects->map(fn ($cs) => [
            'id' => $cs->id,
            'label' => "{$cs->classroom->year_name} · {$cs->classroom->name} — {$cs->subject->name}",
        ])->values();
    }
    
    public function storeMaterial(Request $request, LearningService $service)
    {
        $member = $request->attributes->get('membership');
        $data = $request->validate([
            'class_subject_id' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:200'],
            'topic' => ['nullable', 'string', 'max:120'],
            'content' => ['nullable', 'string'],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'publish_at' => ['nullable', 'date'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,doc,docx,png,jpg,jpeg,txt', 'max:10240'],
        ]);

        $service->createMaterial($member, $data, $request->file('attachment'), $request->user()->id);

        return back()->with('status', 'Materi pembelajaran disimpan.');
    }

    public function materialFile(int $id, Request $request, LearningService $service)
    {
        $member = $request->attributes->get('membership');
        $material = LearningMaterial::with('classSubject')->findOrFail($id);

        if ($member->role === 'student') {
            $service->assertStudentEnrolled($member, $material->classSubject);
            abort_unless($material->isVisibleToStudent(), 403);
        } else {
            $service->assertTeacherOwnsClassSubject($member, $material->classSubject);
        }

        abort_unless($material->attachment_path && Storage::disk('local')->exists($material->attachment_path), 404);

        return Storage::disk('local')->download($material->attachment_path, $material->attachment_name ?: 'materi');
    }

    public function storeAssignment(Request $request, LearningService $service)
    {
        $member = $request->attributes->get('membership');
        $data = $request->validate([
            'class_subject_id' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:200'],
            'instructions' => ['required', 'string'],
            'rubric' => ['nullable', 'string'],
            'max_score' => ['integer', 'min:1', 'max:1000'],
            'due_at' => ['required', 'date'],
            'allow_late' => ['boolean'],
            'allow_resubmit' => ['boolean'],
            'status' => ['sometimes', Rule::in(['draft', 'published', 'closed'])],
            'attachment' => ['nullable', 'file', 'mimes:pdf,doc,docx,png,jpg,jpeg,txt', 'max:10240'],
        ]);

        $service->createAssignment($member, $data, $request->file('attachment'), $request->user()->id);

        return back()->with('status', 'Tugas berhasil dibuat.');
    }

    public function submitAssignment(int $id, Request $request, LearningService $service)
    {
        $member = $request->attributes->get('membership');
        abort_unless($member->role === 'student', 403);

        $assignment = Assignment::findOrFail($id);
        $data = $request->validate([
            'answer_text' => ['nullable', 'string', 'max:20000'],
            'file' => ['nullable', 'file', 'mimes:pdf,doc,docx,png,jpg,jpeg,txt', 'max:10240'],
        ]);

        $service->submitAssignment($member, $assignment, $data['answer_text'] ?? null, $request->file('file'));

        return back()->with('status', 'Tugas berhasil dikirim.');
    }

    public function submissionFile(int $id, Request $request, LearningService $service)
    {
        $member = $request->attributes->get('membership');
        $submission = AssignmentSubmission::with('assignment.classSubject')->findOrFail($id);

        if ($member->role === 'student') {
            abort_unless($submission->student_member_id === $member->id, 403);
        } else {
            $service->assertTeacherOwnsClassSubject($member, $submission->assignment->classSubject);
        }

        abort_unless($submission->file_path && Storage::disk('local')->exists($submission->file_path), 404);

        return Storage::disk('local')->download($submission->file_path, $submission->file_name ?: 'jawaban');
    }

    public function gradeSubmission(int $id, Request $request, LearningService $service)
    {
        $member = $request->attributes->get('membership');
        $submission = AssignmentSubmission::findOrFail($id);
        $data = $request->validate([
            'score' => ['required', 'numeric', 'min:0'],
            'feedback' => ['nullable', 'string', 'max:2000'],
        ]);

        $service->gradeSubmission($member, $submission, (float) $data['score'], $data['feedback'] ?? null, $request->user()->id);

        return back()->with('status', 'Nilai tugas disimpan.');
    }
}
