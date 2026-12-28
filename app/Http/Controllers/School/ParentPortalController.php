<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\AssignmentSubmission;
use App\Models\AttendanceRecord;
use App\Models\ExamAttempt;
use App\Models\ReportCard;
use App\Models\School;
use App\Models\SchoolMember;
use App\Models\StudentGrade;
use App\Services\AuditLogger;
use App\Services\Guardians\GuardianService;
use App\Support\Tenant;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ParentPortalController extends Controller
{
    public function index(Request $request)
    {
        $parent = $request->attributes->get('membership');
        $verifiedIds = GuardianService::verifiedStudentIds($parent);

        $children = SchoolMember::where('school_id', Tenant::id())
            ->whereIn('id', $verifiedIds ?: [-1])
            ->with('user:id,name')
            ->get()
            ->map(fn ($m) => [
                'id' => $m->id,
                'name' => $m->user->name,
                'nis' => $m->nis,
            ])->values();

        $selectedId = $request->query('student_id') ? (int) $request->query('student_id') : ($children->first()['id'] ?? null);

        if ($selectedId !== null && ! in_array($selectedId, $verifiedIds, true)) {
            abort(403, 'Anda tidak memiliki akses terverifikasi ke data siswa ini.');
        }

        $summary = null;
        if ($selectedId !== null) {
            $student = SchoolMember::where('school_id', Tenant::id())->with('user:id,name')->findOrFail($selectedId);

            AuditLogger::record('parent_portal.viewed', $student);

            $grades = StudentGrade::where('student_member_id', $student->id)
                ->where('is_published', true)
                ->with('component.classSubject.subject:id,name')
                ->orderByDesc('id')->limit(50)->get()
                ->map(fn ($g) => [
                    'id' => $g->id,
                    'subject' => $g->component->classSubject->subject->name,
                    'component' => $g->component->name,
                    'score' => $g->score,
                ]);

            $attendance = [
                'present' => AttendanceRecord::where('student_member_id', $student->id)->where('status', 'present')->count(),
                'sick' => AttendanceRecord::where('student_member_id', $student->id)->where('status', 'sick')->count(),
                'permitted' => AttendanceRecord::where('student_member_id', $student->id)->where('status', 'permitted')->count(),
                'absent' => AttendanceRecord::where('student_member_id', $student->id)->where('status', 'absent')->count(),
                'late' => AttendanceRecord::where('student_member_id', $student->id)->where('status', 'late')->count(),
            ];

            $submissions = AssignmentSubmission::where('student_member_id', $student->id)
                ->with('assignment:id,title,due_at')
                ->orderByDesc('id')->limit(20)->get()
                ->map(fn ($s) => [
                    'id' => $s->id,
                    'title' => $s->assignment->title,
                    'status' => $s->status,
                    'score' => $s->score,
                ]);

            $exams = ExamAttempt::where('student_member_id', $student->id)
                ->whereHas('exam', fn ($q) => $q->where('publish_results', true))
                ->with('exam:id,title')
                ->orderByDesc('id')->limit(20)->get()
                ->map(fn ($a) => [
                    'id' => $a->id,
                    'title' => $a->exam->title,
                    'status' => $a->status,
                    'total_score' => $a->total_score,
                ]);

            $reportCards = ReportCard::where('student_member_id', $student->id)
                ->where('status', 'published')
                ->with(['term:id,year_name,semester', 'classroom:id,name'])
                ->orderByDesc('id')->get()
                ->map(fn ($r) => [
                    'id' => $r->id,
                    'term' => "{$r->term->year_name} · Sem {$r->term->semester}",
                    'classroom' => $r->classroom->name,
                    'final_average' => $r->final_average,
                    'teacher_note' => $r->teacher_note,
                    'pdf_url' => route('school.parent.report.pdf', $r->id),
                ]);

            $summary = [
                'student' => ['id' => $student->id, 'name' => $student->user->name, 'nis' => $student->nis],
                'grades' => $grades,
                'attendance' => $attendance,
                'submissions' => $submissions,
                'exams' => $exams,
                'reportCards' => $reportCards,
            ];
        }

        return Inertia::render('School/ParentPortal/Index', [
            'children' => $children,
            'selectedId' => $selectedId,
            'summary' => $summary,
        ]);
    }

    public function reportPdf(int $reportCardId, Request $request)
    {
        $parent = $request->attributes->get('membership');
        $verifiedIds = GuardianService::verifiedStudentIds($parent);

        $card = ReportCard::with(['term', 'classroom', 'student.user'])->findOrFail($reportCardId);
        abort_unless(
            $card->status === 'published' && in_array($card->student_member_id, $verifiedIds, true),
            403,
            'Anda tidak memiliki akses ke raport ini.'
        );

        AuditLogger::record('parent_portal.report_downloaded', $card);

        $school = School::findOrFail(Tenant::id());
        $pdf = Pdf::loadView('pdf.report-card', ['school' => $school, 'card' => $card]);

        return $pdf->download('raport-'.$card->id.'.pdf');
    }
}
