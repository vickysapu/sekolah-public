<?php

namespace App\Services\Academic;

use App\Models\AcademicTerm;
use App\Models\AttendanceRecord;
use App\Models\ClassSubject;
use App\Models\ClassroomEnrollment;
use App\Models\GradeComponent;
use App\Models\GradeCorrectionLog;
use App\Models\ReportCard;
use App\Models\SchoolMember;
use App\Models\StudentGrade;
use App\Services\AuditLogger;
use App\Support\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AcademicManagementService
{
    public function recordAttendance(SchoolMember $actor, array $data, int $userId): AttendanceRecord
    {
        return DB::transaction(function () use ($actor, $data, $userId) {
            $term = AcademicTerm::findOrFail($data['academic_term_id']);
            if ($term->status === 'closed') {
                throw ValidationException::withMessages(['academic_term_id' => 'Periode semester sudah ditutup; absensi tidak dapat diubah.']);
            }

            $cs = ClassSubject::findOrFail($data['class_subject_id']);
            if ($actor->role !== 'admin' && $cs->teacher_member_id !== $actor->id) {
                abort(403, 'Anda tidak ditugaskan pada mata pelajaran ini.');
            }

            $enrolled = ClassroomEnrollment::where('student_member_id', $data['student_member_id'])
                ->where('classroom_id', $cs->classroom_id)
                ->where('status', 'active')
                ->exists();
            if (! $enrolled) {
                throw ValidationException::withMessages(['student_member_id' => 'Siswa tidak terdaftar di kelas ini.']);
            }

            $record = AttendanceRecord::updateOrCreate(
                [
                    'class_subject_id' => $cs->id,
                    'student_member_id' => $data['student_member_id'],
                    'recorded_on' => $data['recorded_on'],
                ],
                [
                    'academic_term_id' => $term->id,
                    'status' => $data['status'],
                    'note' => $data['note'] ?? null,
                    'recorded_by' => $userId,
                ]
            );

            AuditLogger::record('attendance.recorded', $record, ['status' => $record->status]);

            return $record;
        });
    }

    public function createComponent(SchoolMember $actor, array $data): GradeComponent
    {
        return DB::transaction(function () use ($actor, $data) {
            $term = AcademicTerm::findOrFail($data['academic_term_id']);
            if ($term->status === 'closed') {
                throw ValidationException::withMessages(['academic_term_id' => 'Periode sudah ditutup.']);
            }

            $cs = ClassSubject::findOrFail($data['class_subject_id']);
            if ($actor->role !== 'admin' && $cs->teacher_member_id !== $actor->id) {
                abort(403);
            }

            $currentWeight = GradeComponent::where('academic_term_id', $term->id)
                ->where('class_subject_id', $cs->id)
                ->sum('weight');

            if ($currentWeight + $data['weight'] > 100) {
                throw ValidationException::withMessages(['weight' => 'Total bobot komponen pada mata pelajaran ini tidak boleh melebihi 100%.']);
            }

            $comp = GradeComponent::create([
                'academic_term_id' => $term->id,
                'class_subject_id' => $cs->id,
                'name' => $data['name'],
                'weight' => $data['weight'],
            ]);

            AuditLogger::record('grades.component_created', $comp, ['weight' => $comp->weight]);

            return $comp;
        });
    }

    public function saveGrade(SchoolMember $actor, int $componentId, int $studentMemberId, float $score, ?string $note, int $userId): StudentGrade
    {
        return DB::transaction(function () use ($actor, $componentId, $studentMemberId, $score, $note, $userId) {
            $comp = GradeComponent::with('classSubject')->findOrFail($componentId);
            $term = AcademicTerm::findOrFail($comp->academic_term_id);
            if ($term->status === 'closed') {
                throw ValidationException::withMessages(['grade' => 'Periode sudah ditutup; gunakan mekanisme koreksi nilai resmi.']);
            }

            if ($actor->role !== 'admin' && $comp->classSubject->teacher_member_id !== $actor->id) {
                abort(403);
            }

            $enrolled = ClassroomEnrollment::where('student_member_id', $studentMemberId)
                ->where('classroom_id', $comp->classSubject->classroom_id)
                ->where('status', 'active')
                ->exists();
            if (! $enrolled) {
                throw ValidationException::withMessages(['student_member_id' => 'Siswa tidak terdaftar di kelas ini.']);
            }

            $existing = StudentGrade::where('grade_component_id', $comp->id)
                ->where('student_member_id', $studentMemberId)
                ->lockForUpdate()
                ->first();

            if ($existing && $existing->is_published) {
                throw ValidationException::withMessages(['grade' => 'Nilai sudah dipublikasikan dan terkunci. Gunakan fitur koreksi nilai dengan alasan.']);
            }

            return StudentGrade::updateOrCreate(
                ['grade_component_id' => $comp->id, 'student_member_id' => $studentMemberId],
                ['score' => $score, 'note' => $note, 'graded_by' => $userId]
            );
        });
    }

    public function publishSubjectGrades(SchoolMember $actor, int $termId, int $classSubjectId): void
    {
        $cs = ClassSubject::findOrFail($classSubjectId);
        if ($actor->role !== 'admin' && $cs->teacher_member_id !== $actor->id) {
            abort(403);
        }

        $compIds = GradeComponent::where('academic_term_id', $termId)
            ->where('class_subject_id', $cs->id)
            ->pluck('id');

        StudentGrade::whereIn('grade_component_id', $compIds)->update(['is_published' => true]);
        AuditLogger::record('grades.published', $cs, ['term_id' => $termId]);
    }

    public function correctGrade(int $gradeId, float $newScore, string $reason, int $userId): StudentGrade
    {
        return DB::transaction(function () use ($gradeId, $newScore, $reason, $userId) {
            $grade = StudentGrade::lockForUpdate()->findOrFail($gradeId);
            $oldScore = (float) $grade->score;

            $grade->score = $newScore;
            $grade->save();

            GradeCorrectionLog::create([
                'student_grade_id' => $grade->id,
                'old_score' => $oldScore,
                'new_score' => $newScore,
                'reason' => $reason,
                'corrected_by' => $userId,
            ]);

            AuditLogger::record('grades.corrected', $grade, [
                'old_score' => $oldScore,
                'new_score' => $newScore,
                'reason' => $reason,
            ]);

            return $grade;
        });
    }

    /**
     * Menghitung nilai akhir mata pelajaran dengan formula berbobot:
     * sum(score * weight) / sum(weight).
     */
    public function computeSubjectFinalScore(int $termId, int $classSubjectId, int $studentMemberId): ?float
    {
        $components = GradeComponent::where('academic_term_id', $termId)
            ->where('class_subject_id', $classSubjectId)
            ->get();

        if ($components->isEmpty()) {
            return null;
        }

        $grades = StudentGrade::whereIn('grade_component_id', $components->pluck('id'))
            ->where('student_member_id', $studentMemberId)
            ->get()
            ->keyBy('grade_component_id');

        $weightedSum = 0.0;
        $weightTotal = 0;

        foreach ($components as $comp) {
            $g = $grades->get($comp->id);
            if ($g !== null) {
                $weightedSum += ((float) $g->score) * $comp->weight;
                $weightTotal += $comp->weight;
            }
        }

        if ($weightTotal === 0) {
            return null;
        }

        return round($weightedSum / $weightTotal, 2);
    }

    public function generateReportCard(int $termId, int $classroomId, int $studentMemberId, ?string $teacherNote, int $userId, bool $publish = false): ReportCard
    {
        return DB::transaction(function () use ($termId, $classroomId, $studentMemberId, $teacherNote, $userId, $publish) {
            $term = AcademicTerm::findOrFail($termId);

            $existing = ReportCard::where('academic_term_id', $term->id)
                ->where('student_member_id', $studentMemberId)
                ->lockForUpdate()
                ->first();

            if ($existing && $existing->status === 'published' && $term->status === 'closed') {
                throw ValidationException::withMessages(['report' => 'Raport pada periode tertutup tidak dapat diubah.']);
            }

            $attendanceRows = AttendanceRecord::where('academic_term_id', $term->id)
                ->where('student_member_id', $studentMemberId)
                ->get();

            $attendanceSummary = [
                'present' => $attendanceRows->where('status', 'present')->count(),
                'sick' => $attendanceRows->where('status', 'sick')->count(),
                'permitted' => $attendanceRows->where('status', 'permitted')->count(),
                'absent' => $attendanceRows->where('status', 'absent')->count(),
                'late' => $attendanceRows->where('status', 'late')->count(),
            ];

            $classSubjects = ClassSubject::with('subject:id,code,name')
                ->where('classroom_id', $classroomId)
                ->get();

            $subjectGrades = [];
            $scores = [];
            foreach ($classSubjects as $cs) {
                $final = $this->computeSubjectFinalScore($term->id, $cs->id, $studentMemberId);
                $subjectGrades[] = [
                    'subject_code' => $cs->subject->code,
                    'subject_name' => $cs->subject->name,
                    'final_score' => $final,
                ];
                if ($final !== null) {
                    $scores[] = $final;
                }
            }

            $avg = count($scores) > 0 ? round(array_sum($scores) / count($scores), 2) : 0.0;

            $card = ReportCard::updateOrCreate(
                ['academic_term_id' => $term->id, 'student_member_id' => $studentMemberId],
                [
                    'classroom_id' => $classroomId,
                    'teacher_note' => $teacherNote,
                    'attendance_summary' => $attendanceSummary,
                    'subject_grades' => $subjectGrades,
                    'final_average' => $avg,
                    'status' => $publish ? 'published' : 'draft',
                    'published_at' => $publish ? now() : null,
                    'published_by' => $publish ? $userId : null,
                ]
            );

            AuditLogger::record($publish ? 'report_card.published' : 'report_card.generated', $card, [
                'term_id' => $term->id,
                'final_average' => $avg,
            ]);

            return $card;
        });
    }
}
