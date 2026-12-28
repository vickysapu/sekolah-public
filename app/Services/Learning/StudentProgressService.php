<?php

namespace App\Services\Learning;

use App\Models\AssignmentSubmission;
use App\Models\ClassSubject;
use App\Models\ClassroomEnrollment;
use App\Models\ExamAttempt;
use App\Models\SchoolMember;
use App\Models\StudentGrade;

class StudentProgressService
{
    /** Batas saran meninjau ulang. Sesuaikan dengan KKM/kebijakan sekolah. */
    public const REVIEW_BELOW = 75;

    public function summaryForStudent(SchoolMember $student, ?int $teacherMemberId = null): array
    {
        $classIds = ClassroomEnrollment::where('student_member_id', $student->id)
            ->where('status', 'active')->pluck('classroom_id')->all();

        $classSubjects = ClassSubject::with('subject:id,code,name')
            ->whereIn('classroom_id', $classIds ?: [-1])
            ->when($teacherMemberId, fn ($q) => $q->where('teacher_member_id', $teacherMemberId))
            ->get();

        return $classSubjects->map(function ($cs) use ($student) {
            $grades = StudentGrade::where('student_member_id', $student->id)
                ->where('is_published', true)
                ->whereHas('component', fn ($q) => $q->where('class_subject_id', $cs->id))
                ->pluck('score');

            $submissions = AssignmentSubmission::where('student_member_id', $student->id)
                ->whereHas('assignment', fn ($q) => $q->where('class_subject_id', $cs->id))
                ->count();

            $examPoints = ExamAttempt::where('student_member_id', $student->id)
                ->where('status', 'graded')
                ->whereHas('exam', fn ($q) => $q->where('class_subject_id', $cs->id)->where('publish_results', true))
                ->avg('total_score');

            $average = $grades->isNotEmpty() ? round((float) $grades->avg(), 2) : null;

            $recommendation = match (true) {
                $average === null => 'Belum ada nilai terbit, jadi belum ada saran.',
                $average < self::REVIEW_BELOW => "Rata-rata nilai {$average}, di bawah ".self::REVIEW_BELOW.'. Tinjau ulang materi bersama guru.',
                default => "Rata-rata nilai {$average}. Pertahankan dan lanjutkan latihan.",
            };

            return [
                'subject_id' => $cs->subject->id,
                'subject_name' => $cs->subject->name,
                'average_grade' => $average,
                'grades_count' => $grades->count(),
                'submissions_count' => $submissions,
                'exam_points' => $examPoints !== null ? round((float) $examPoints, 2) : null,
                'recommendation' => $recommendation,
            ];
        })->values()->all();
    }
}
