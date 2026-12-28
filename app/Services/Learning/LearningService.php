<?php

namespace App\Services\Learning;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\AssignmentSubmissionRevision;
use App\Models\ClassSubject;
use App\Models\ClassroomEnrollment;
use App\Models\LearningMaterial;
use App\Models\SchoolMember;
use App\Services\AuditLogger;
use App\Support\Tenant;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class LearningService
{
    public function assertTeacherOwnsClassSubject(SchoolMember $member, ClassSubject $cs): void
    {
        if ($member->role === 'admin') {
            return;
        }

        if ($member->role !== 'teacher' || $cs->teacher_member_id !== $member->id) {
            abort(403, 'Anda tidak ditugaskan pada mata pelajaran dan kelas ini.');
        }
    }

    public function studentClassroomIds(SchoolMember $student): array
    {
        return ClassroomEnrollment::where('student_member_id', $student->id)
            ->where('status', 'active')
            ->pluck('classroom_id')
            ->all();
    }

    public function assertStudentEnrolled(SchoolMember $student, ClassSubject $cs): void
    {
        $enrolled = ClassroomEnrollment::where('student_member_id', $student->id)
            ->where('classroom_id', $cs->classroom_id)
            ->where('status', 'active')
            ->exists();

        abort_unless($enrolled, 403, 'Anda tidak terdaftar pada kelas ini.');
    }

    public function createMaterial(SchoolMember $actor, array $data, ?UploadedFile $file, int $userId): LearningMaterial
    {
        $cs = ClassSubject::findOrFail($data['class_subject_id']);
        $this->assertTeacherOwnsClassSubject($actor, $cs);

        $path = $file ? Storage::disk('local')->putFile('materials/'.Tenant::id(), $file) : null;

        $material = LearningMaterial::create([
            'class_subject_id' => $cs->id,
            'title' => $data['title'],
            'topic' => $data['topic'] ?? null,
            'content' => $data['content'] ?? null,
            'attachment_path' => $path,
            'attachment_name' => $file?->getClientOriginalName(),
            'attachment_mime' => $file?->getMimeType(),
            'status' => $data['status'] ?? 'draft',
            'publish_at' => $data['publish_at'] ?? null,
            'created_by' => $userId,
        ]);

        AuditLogger::record('learning.material_created', $material, ['class_subject_id' => $cs->id]);

        return $material;
    }

    public function createAssignment(SchoolMember $actor, array $data, ?UploadedFile $file, int $userId): Assignment
    {
        $cs = ClassSubject::findOrFail($data['class_subject_id']);
        $this->assertTeacherOwnsClassSubject($actor, $cs);

        $path = $file ? Storage::disk('local')->putFile('assignments/'.Tenant::id(), $file) : null;

        $assignment = Assignment::create([
            'class_subject_id' => $cs->id,
            'title' => $data['title'],
            'instructions' => $data['instructions'],
            'rubric' => $data['rubric'] ?? null,
            'attachment_path' => $path,
            'attachment_name' => $file?->getClientOriginalName(),
            'max_score' => $data['max_score'] ?? 100,
            'due_at' => $data['due_at'],
            'allow_late' => (bool) ($data['allow_late'] ?? false),
            'allow_resubmit' => (bool) ($data['allow_resubmit'] ?? false),
            'status' => $data['status'] ?? 'published',
            'created_by' => $userId,
        ]);

        AuditLogger::record('learning.assignment_created', $assignment, ['class_subject_id' => $cs->id]);

        return $assignment;
    }

    public function submitAssignment(
        SchoolMember $student,
        Assignment $assignment,
        ?string $answerText,
        ?UploadedFile $file
    ): AssignmentSubmission {
        return DB::transaction(function () use ($student, $assignment, $answerText, $file) {
            $assignment = Assignment::with('classSubject')->lockForUpdate()->findOrFail($assignment->id);
            $this->assertStudentEnrolled($student, $assignment->classSubject);

            if ($assignment->status !== 'published') {
                throw ValidationException::withMessages(['assignment' => 'Tugas tidak sedang dibuka untuk pengumpulan.']);
            }

            if (blank($answerText) && ! $file) {
                throw ValidationException::withMessages(['answer_text' => 'Isi jawaban teks atau unggah file.']);
            }

            $now = now();
            $isLate = $now->gt($assignment->due_at);

            if ($isLate && ! $assignment->allow_late) {
                throw ValidationException::withMessages(['assignment' => 'Batas waktu pengumpulan sudah berakhir.']);
            }

            $existing = AssignmentSubmission::where('assignment_id', $assignment->id)
                ->where('student_member_id', $student->id)
                ->lockForUpdate()
                ->first();

            if ($existing && ! $assignment->allow_resubmit) {
                throw ValidationException::withMessages(['assignment' => 'Tugas sudah dikirim dan tidak mengizinkan kirim ulang.']);
            }

            if ($existing && $existing->status === 'graded' && ! $assignment->allow_resubmit) {
                throw ValidationException::withMessages(['assignment' => 'Tugas sudah dinilai dan tidak dapat diubah.']);
            }

            $filePath = $file ? Storage::disk('local')->putFile('submissions/'.Tenant::id(), $file) : $existing?->file_path;
            $fileName = $file ? $file->getClientOriginalName() : $existing?->file_name;
            $fileMime = $file ? $file->getMimeType() : $existing?->file_mime;

            $revisionNumber = $existing ? ($existing->revision_number + 1) : 1;

            $submission = AssignmentSubmission::updateOrCreate(
                ['assignment_id' => $assignment->id, 'student_member_id' => $student->id],
                [
                    'answer_text' => $answerText ?? $existing?->answer_text,
                    'file_path' => $filePath,
                    'file_name' => $fileName,
                    'file_mime' => $fileMime,
                    'revision_number' => $revisionNumber,
                    'status' => $isLate ? 'late' : 'submitted',
                    'is_late' => $isLate,
                    'submitted_at' => $now,
                ]
            );

            AssignmentSubmissionRevision::create([
                'submission_id' => $submission->id,
                'revision_number' => $revisionNumber,
                'answer_text' => $submission->answer_text,
                'file_path' => $submission->file_path,
                'file_name' => $submission->file_name,
                'is_late' => $isLate,
                'submitted_at' => $now,
            ]);

            AuditLogger::record('learning.assignment_submitted', $submission, [
                'assignment_id' => $assignment->id,
                'revision' => $revisionNumber,
                'is_late' => $isLate,
            ]);

            return $submission;
        });
    }

    public function gradeSubmission(
        SchoolMember $actor,
        AssignmentSubmission $submission,
        float $score,
        ?string $feedback,
        int $userId
    ): AssignmentSubmission {
        return DB::transaction(function () use ($actor, $submission, $score, $feedback, $userId) {
            $submission = AssignmentSubmission::with('assignment.classSubject')->lockForUpdate()->findOrFail($submission->id);
            $this->assertTeacherOwnsClassSubject($actor, $submission->assignment->classSubject);

            if ($score < 0 || $score > $submission->assignment->max_score) {
                throw ValidationException::withMessages([
                    'score' => "Nilai harus antara 0 dan {$submission->assignment->max_score}.",
                ]);
            }

            $submission->score = $score;
            $submission->feedback = $feedback;
            $submission->status = 'graded';
            $submission->graded_by = $userId;
            $submission->graded_at = now();
            $submission->save();

            AuditLogger::record('learning.submission_graded', $submission, ['score' => $score]);

            return $submission;
        });
    }
}
