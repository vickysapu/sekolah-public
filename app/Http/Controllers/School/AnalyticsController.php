<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\AcademicTerm;
use App\Models\AssignmentSubmission;
use App\Models\AttendanceRecord;
use App\Models\ClassSubject;
use App\Models\Classroom;
use App\Models\ClassroomEnrollment;
use App\Models\ExamAttempt;
use App\Models\ReportCard;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AnalyticsController extends Controller
{
    public function index(Request $request)
    {
        $terms = AcademicTerm::orderByDesc('year_name')->orderBy('semester')->get(['id', 'year_name', 'semester', 'status']);
        $termId = $request->query('academic_term_id')
            ? (int) $request->query('academic_term_id')
            : ($terms->firstWhere('status', 'active')?->id ?? $terms->first()?->id);

        $classrooms = Classroom::orderByDesc('year_name')->orderBy('name')->get(['id', 'year_name', 'name']);
        $classroomId = $request->query('classroom_id') ? (int) $request->query('classroom_id') : null;

        $summary = $this->computeSummary($termId, $classroomId);

        return Inertia::render('School/Analytics/Index', [
            'terms' => $terms,
            'classrooms' => $classrooms,
            'filters' => ['academic_term_id' => $termId, 'classroom_id' => $classroomId],
            'summary' => $summary,
            'exportUrl' => route('school.analytics.export', array_filter([
                'academic_term_id' => $termId,
                'classroom_id' => $classroomId,
            ])),
        ]);
    }

    public function export(Request $request)
    {
        $termId = $request->query('academic_term_id') ? (int) $request->query('academic_term_id') : null;
        $classroomId = $request->query('classroom_id') ? (int) $request->query('classroom_id') : null;
        $summary = $this->computeSummary($termId, $classroomId);

        $lines = [
            'Metrik,Nilai,Rumus / Sumber',
            sprintf('"Total Siswa Aktif",%d,"Jumlah classroom_enrollments berstatus active"', $summary['active_students']),
            sprintf('"Tingkat Kehadiran (%%)",%s,"present / total catatan absensi * 100"', $summary['attendance_rate'] ?? 'N/A'),
            sprintf('"Rata-rata Nilai Ujian",%s,"AVG(total_score) dari exam_attempts berstatus submitted/graded"', $summary['exam_average'] ?? 'N/A'),
            sprintf('"Rata-rata Nilai Raport",%s,"AVG(final_average) dari report_cards pada semester terpilih"', $summary['report_average'] ?? 'N/A'),
            sprintf('"Total Pengumpulan Tugas",%d,"Jumlah assignment_submissions pada scope terpilih"', $summary['submissions_count']),
        ];

        return response(implode("\n", $lines)."\n", 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="analitik-sekolah.csv"',
        ]);
    }

    protected function computeSummary(?int $termId, ?int $classroomId): array
    {
        $csIds = $classroomId
            ? ClassSubject::where('classroom_id', $classroomId)->pluck('id')->all()
            : null;

        $activeStudents = ClassroomEnrollment::where('status', 'active')
            ->when($classroomId, fn ($q) => $q->where('classroom_id', $classroomId))
            ->distinct('student_member_id')
            ->count('student_member_id');

        $attQuery = AttendanceRecord::query()
            ->when($termId, fn ($q) => $q->where('academic_term_id', $termId))
            ->when($csIds !== null, fn ($q) => $q->whereIn('class_subject_id', $csIds ?: [-1]));
        $attTotal = (clone $attQuery)->count();
        $attPresent = (clone $attQuery)->where('status', 'present')->count();
        $attendanceRate = $attTotal > 0 ? round(($attPresent / $attTotal) * 100, 2) : null;

        $examAvg = ExamAttempt::whereIn('status', ['submitted', 'graded'])
            ->when($csIds !== null, fn ($q) => $q->whereHas('exam', fn ($e) => $e->whereIn('class_subject_id', $csIds ?: [-1])))
            ->avg('total_score');

        $reportAvg = ReportCard::query()
            ->when($termId, fn ($q) => $q->where('academic_term_id', $termId))
            ->when($classroomId, fn ($q) => $q->where('classroom_id', $classroomId))
            ->avg('final_average');

        $submissionsCount = AssignmentSubmission::query()
            ->when($csIds !== null, fn ($q) => $q->whereHas('assignment', fn ($a) => $a->whereIn('class_subject_id', $csIds ?: [-1])))
            ->count();

        return [
            'active_students' => $activeStudents,
            'attendance_records' => $attTotal,
            'attendance_rate' => $attendanceRate,
            'exam_average' => $examAvg !== null ? round((float) $examAvg, 2) : null,
            'report_average' => $reportAvg !== null ? round((float) $reportAvg, 2) : null,
            'submissions_count' => $submissionsCount,
        ];
    }
}
