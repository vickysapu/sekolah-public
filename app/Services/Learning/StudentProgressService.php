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
    public function summaryForStudent(SchoolMember $student): array
    {
        $classIds = ClassroomEnrollment::where('student_member_id', $student->id)
            ->where('status', 'active')
            ->pluck('classroom_id')
            ->all();

        $classSubjects = ClassSubject::with('subject:id,code,name')
            ->whereIn('classroom_id', $classIds ?: [-1])
            ->get();

        $items = [];
        foreach ($classSubjects as $cs) {
            $grades = StudentGrade::where('student_member_id', $student->id)
                ->where('is_published', true)
                ->whereHas('component', fn ($q) => $q->where('class_subject_id', $cs->id))
                ->pluck('score');

            $submissionsCount = AssignmentSubmission::where('student_member_id', $student->id)
                ->whereHas('assignment', fn ($q) => $q->where('class_subject_id', $cs->id))
                ->count();

            $examAvg = ExamAttempt::where('student_member_id', $student->id)
                ->whereIn('status', ['submitted', 'graded'])
                ->whereHas('exam', fn ($q) => $q->where('class_subject_id', $cs->id)->where('publish_results', true))
                ->avg('total_score');

            $hasData = $grades->isNotEmpty() || $submissionsCount > 0 || $examAvg !== null;
            $avgGrade = $grades->isNotEmpty() ? round((float) $grades->avg(), 2) : null;

            $recommendation = ! $hasData
                ? 'Belum ada data penilaian; lanjutkan mengikuti materi dan tugas kelas.'
                : ($avgGrade !== null && $avgGrade < 75
                    ? 'Disarankan meninjau ulang materi dan latihan pada mata pelajaran ini bersama guru.'
                    : 'Progres belajar berjalan baik berdasarkan data penilaian yang tersedia.');

            $items[] = [
                'subject_id' => $cs->subject->id,
                'subject_name' => $cs->subject->name,
                'status_label' => $hasData ? 'data_tersedia' : 'belum_ada_data',
                'average_grade' => $avgGrade,
                'submissions_count' => $submissionsCount,
                'exam_average' => $examAvg !== null ? round((float) $examAvg, 2) : null,
                'recommendation' => $recommendation,
            ];
        }

        return $items;
    }
}
