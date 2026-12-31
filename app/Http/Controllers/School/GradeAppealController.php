<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\GradeAppeal;
use App\Models\StudentGrade;
use App\Services\Academic\AcademicManagementService;
use App\Services\AuditLogger;
use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class GradeAppealController extends Controller
{
    public function index(Request $request)
    {
        $member = $request->attributes->get('membership');
        $isStudent = $member->role === 'student';

        $appeals = GradeAppeal::with(['grade.component.classSubject.subject', 'student.user:id,name'])
            ->when($isStudent, fn ($q) => $q->where('student_member_id', $member->id))
            ->when($member->role === 'teacher', fn ($q) => $q->whereHas('grade.component.classSubject', fn ($c) => $c->where('teacher_member_id', $member->id)))
            ->latest('id')->limit(100)->get()
            ->map(fn ($a) => $a->only('id', 'reason', 'status', 'score_before', 'score_after', 'decision_note') + [
                'student' => $a->student->user->name,
                'label' => $a->grade->component->classSubject->subject->name.': '.$a->grade->component->name,
            ]);

        return Inertia::render('School/Appeals/Index', [
            'isStudent' => $isStudent,
            'canCorrect' => Permissions::route($member, 'school.grades.correct'),
            'appeals' => $appeals,
            'grades' => $isStudent
                ? StudentGrade::with('component.classSubject.subject')
                    ->where('student_member_id', $member->id)->where('is_published', true)->latest('id')->get()
                    ->map(fn ($g) => ['id' => $g->id, 'label' => $g->component->classSubject->subject->name.': '.$g->component->name.' ('.$g->score.')'])
                : [],
        ]);
    }

    public function store(Request $request)
    {
        $member = $request->attributes->get('membership');
        $data = $request->validate([
            'student_grade_id' => ['required', 'integer'],
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        DB::transaction(function () use ($data, $member) {
            $grade = StudentGrade::where('student_member_id', $member->id)->where('is_published', true)
                ->lockForUpdate()->findOrFail($data['student_grade_id']);

            if (GradeAppeal::where('student_grade_id', $grade->id)->where('status', 'open')->exists()) {
                throw ValidationException::withMessages(['student_grade_id' => 'Keberatan untuk nilai ini masih diproses.']);
            }

            $appeal = GradeAppeal::create($data + ['student_member_id' => $member->id, 'status' => 'open', 'score_before' => $grade->score]);
            AuditLogger::record('appeal.created', $appeal);
        });

        return back()->with('status', 'Keberatan dikirim.');
    }

    public function decide(int $id, Request $request, AcademicManagementService $service)
    {
        $member = $request->attributes->get('membership');
        $data = $request->validate([
            'status' => ['required', Rule::in(['accepted', 'rejected'])],
            'decision_note' => ['required', 'string', 'min:5', 'max:500'],
            'score_after' => ['required_if:status,accepted', 'nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        DB::transaction(function () use ($id, $data, $member, $request, $service) {
            $appeal = GradeAppeal::with('grade.component.classSubject')->lockForUpdate()->findOrFail($id);

            if ($member->role === 'teacher') {
                abort_unless($appeal->grade->component->classSubject->teacher_member_id === $member->id, 403);
            }
            if ($appeal->status !== 'open') {
                throw ValidationException::withMessages(['status' => 'Keberatan sudah diputuskan.']);
            }

            if ($data['status'] === 'accepted') {
                abort_unless(Permissions::route($member, 'school.grades.correct'), 403);
                $service->correctGrade($appeal->student_grade_id, (float) $data['score_after'], $data['decision_note'], $request->user()->id);
            } else {
                $data['score_after'] = null;
            }

            $appeal->update($data + ['decided_by' => $request->user()->id, 'decided_at' => now()]);
            AuditLogger::record('appeal.decided', $appeal, ['status' => $appeal->status]);
        });

        return back()->with('status', 'Keputusan disimpan.');
    }
}
