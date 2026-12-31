<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\AcademicTerm;
use App\Models\AttendanceRecord;
use App\Models\ClassSubject;
use App\Models\ClassroomEnrollment;
use App\Models\GradeComponent;
use App\Models\ReportCard;
use App\Models\School;
use App\Models\StudentGrade;
use App\Services\Academic\AcademicManagementService;
use App\Support\Permissions;
use App\Support\Tenant;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class AcademicManagementController extends Controller
{
    public function index(Request $request)
    {
        $member = $request->attributes->get('membership');
        $canManage = Permissions::route($member, 'school.grades.store');
        $canCorrect = Permissions::route($member, 'school.grades.correct');

        $terms = AcademicTerm::orderByDesc('year_name')->orderBy('semester')->get(['id', 'year_name', 'semester', 'status']);

        $csQuery = ClassSubject::with(['classroom:id,name,year_name', 'subject:id,name']);
        if ($member->role === 'teacher') {
            $csQuery->where('teacher_member_id', $member->id);
        } elseif ($member->role === 'student') {
            $classIds = ClassroomEnrollment::where('student_member_id', $member->id)
                ->where('status', 'active')->pluck('classroom_id')->all();
            $csQuery->whereIn('classroom_id', $classIds ?: [-1]);
        }
        $classSubjects = $csQuery->get();

        $reportCardsQuery = ReportCard::with(['term:id,year_name,semester', 'classroom:id,name', 'student.user:id,name'])
            ->orderByDesc('id')->limit(100);
        if ($member->role === 'student') {
            $reportCardsQuery->where('student_member_id', $member->id)->where('status', 'published');
        }

        return Inertia::render('School/Grades/Index', [
            'canManage' => $canManage,
            'canCorrect' => $canCorrect,
            'isStudent' => $member->role === 'student',
            'terms' => $terms,
            'classSubjects' => $classSubjects->map(fn ($cs) => [
                'id' => $cs->id,
                'classroom_id' => $cs->classroom_id,
                'label' => "{$cs->classroom->year_name} · {$cs->classroom->name} — {$cs->subject->name}",
            ])->values(),
            'components' => GradeComponent::with('classSubject.subject:id,name')->orderByDesc('id')->limit(100)->get()
                ->map(fn ($c) => [
                    'id' => $c->id,
                    'name' => $c->name,
                    'weight' => $c->weight,
                    'subject' => $c->classSubject->subject->name,
                    'academic_term_id' => $c->academic_term_id,
                    'class_subject_id' => $c->class_subject_id,
                ]),
            'grades' => StudentGrade::with(['component.classSubject.subject:id,name', 'student.user:id,name'])
                ->when($member->role === 'student', fn ($q) => $q->where('student_member_id', $member->id)->where('is_published', true))
                ->orderByDesc('id')->limit(200)->get()
                ->map(fn ($g) => [
                    'id' => $g->id,
                    'student_name' => $g->student->user->name,
                    'subject' => $g->component->classSubject->subject->name,
                    'component' => $g->component->name,
                    'score' => $g->score,
                    'is_published' => $g->is_published,
                ]),
            'reportCards' => $reportCardsQuery->get()->map(fn ($r) => [
                'id' => $r->id,
                'term' => "{$r->term->year_name} · Sem {$r->term->semester}",
                'classroom' => $r->classroom->name,
                'student_name' => $r->student->user->name,
                'final_average' => $r->final_average,
                'status' => $r->status,
                'pdf_url' => route('school.grades.report.pdf', $r->id),
            ]),
        ]);
    }

    public function storeAttendance(Request $request, AcademicManagementService $service)
    {
        $member = $request->attributes->get('membership');
        $data = $request->validate([
            'academic_term_id' => ['required', 'integer'],
            'class_subject_id' => ['required', 'integer'],
            'student_member_id' => ['required', 'integer'],
            'recorded_on' => ['required', 'date_format:Y-m-d'],
            'status' => ['required', Rule::in(AttendanceRecord::STATUSES)],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $service->recordAttendance($member, $data, $request->user()->id);

        return back()->with('status', 'Absensi disimpan.');
    }

    public function storeComponent(Request $request, AcademicManagementService $service)
    {
        $member = $request->attributes->get('membership');
        $data = $request->validate([
            'academic_term_id' => ['required', 'integer'],
            'class_subject_id' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:80'],
            'weight' => ['required', 'integer', 'min:1', 'max:100'],
        ]);

        $service->createComponent($member, $data);

        return back()->with('status', 'Komponen nilai ditambahkan.');
    }

    public function storeGrade(Request $request, AcademicManagementService $service)
    {
        $member = $request->attributes->get('membership');
        $data = $request->validate([
            'grade_component_id' => ['required', 'integer'],
            'student_member_id' => ['required', 'integer'],
            'score' => ['required', 'numeric', 'min:0', 'max:100'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $service->saveGrade($member, $data['grade_component_id'], $data['student_member_id'], (float) $data['score'], $data['note'] ?? null, $request->user()->id);

        return back()->with('status', 'Nilai disimpan.');
    }

    public function publishGrades(Request $request, AcademicManagementService $service)
    {
        $member = $request->attributes->get('membership');
        $data = $request->validate([
            'academic_term_id' => ['required', 'integer'],
            'class_subject_id' => ['required', 'integer'],
        ]);

        $service->publishSubjectGrades($member, $data['academic_term_id'], $data['class_subject_id']);

        return back()->with('status', 'Nilai dipublikasikan.');
    }

    public function correctGrade(int $id, Request $request, AcademicManagementService $service)
    {
        $data = $request->validate([
            'score' => ['required', 'numeric', 'min:0', 'max:100'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $service->correctGrade($id, (float) $data['score'], $data['reason'], $request->user()->id);

        return back()->with('status', 'Koreksi nilai tercatat.');
    }

    public function generateReport(Request $request, AcademicManagementService $service)
    {
        $data = $request->validate([
            'academic_term_id' => ['required', 'integer'],
            'classroom_id' => ['required', 'integer'],
            'student_member_id' => ['required', 'integer'],
            'teacher_note' => ['nullable', 'string', 'max:1000'],
            'publish' => ['boolean'],
        ]);

        $service->generateReportCard(
            $data['academic_term_id'],
            $data['classroom_id'],
            $data['student_member_id'],
            $data['teacher_note'] ?? null,
            $request->user()->id,
            (bool) ($data['publish'] ?? false)
        );

        return back()->with('status', 'Raport berhasil dibuat.');
    }

    public function reportPdf(int $id, Request $request)
    {
        $member = $request->attributes->get('membership');
        $card = ReportCard::with(['term', 'classroom', 'student.user'])->findOrFail($id);

        abort_if($member->role === 'parent', 403); // orang tua memakai portal orang tua

        if ($member->role === 'student') {
            abort_unless($card->student_member_id === $member->id && $card->status === 'published', 403);
        }

        $school = School::findOrFail(Tenant::id());

        $pdf = Pdf::loadView('pdf.report-card', [
            'school' => $school,
            'card' => $card,
        ]);

        return $pdf->download('raport-'.$card->id.'.pdf');
    }
}
