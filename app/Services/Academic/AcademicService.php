<?php

namespace App\Services\Academic;

use App\Models\AcademicEvent;
use App\Models\AcademicTerm;
use App\Models\ClassSubject;
use App\Models\Classroom;
use App\Models\ClassroomEnrollment;
use App\Models\School;
use App\Models\SchoolMember;
use App\Models\Subject;
use App\Services\AuditLogger;
use App\Support\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AcademicService
{
    /** Tahun ajaran dianggap tertutup bila punya semester dan semuanya sudah closed. */
    public function yearClosed(string $year): bool
    {
        $terms = AcademicTerm::where('year_name', $year)->pluck('status');

        return $terms->isNotEmpty() && $terms->every(fn ($s) => $s === 'closed');
    }

    public function createTerm(array $d): AcademicTerm
    {
        return DB::transaction(function () use ($d) {
            $this->lockSchool();

            if (AcademicTerm::where('year_name', $d['year_name'])->where('semester', $d['semester'])->exists()) {
                $this->fail('semester', 'Semester ini sudah ada pada tahun ajaran tersebut.');
            }

            $overlap = AcademicTerm::where('starts_on', '<=', $d['ends_on'])
                ->where('ends_on', '>=', $d['starts_on'])->exists();

            if ($overlap) {
                $this->fail('starts_on', 'Rentang tanggal bertabrakan dengan semester lain.');
            }

            $term = new AcademicTerm($d);
            $term->status = 'planned';
            $term->save();

            AuditLogger::record('academic.term_created', $term, ['year' => $d['year_name'], 'semester' => $d['semester']]);

            return $term;
        });
    }

    public function activateTerm(int $id): void
    {
        DB::transaction(function () use ($id) {
            $this->lockSchool(); // mencegah dua semester aktif dari request bersamaan

            $term = AcademicTerm::whereKey($id)->firstOrFail();

            if ($term->status !== 'planned') {
                $this->fail('status', 'Hanya semester berstatus direncanakan yang dapat diaktifkan.');
            }

            if (AcademicTerm::where('status', 'active')->exists()) {
                $this->fail('status', 'Masih ada semester aktif. Tutup dulu sebelum mengaktifkan yang lain.');
            }

            $term->status = 'active';
            $term->save();

            AuditLogger::record('academic.term_activated', $term, ['year' => $term->year_name, 'semester' => $term->semester]);
        });
    }

    public function closeTerm(int $id): void
    {
        DB::transaction(function () use ($id) {
            $this->lockSchool();

            $term = AcademicTerm::whereKey($id)->firstOrFail();

            if ($term->status !== 'active') {
                $this->fail('status', 'Hanya semester aktif yang dapat ditutup.');
            }

            $term->status = 'closed';
            $term->save();

            AuditLogger::record('academic.term_closed', $term, ['year' => $term->year_name, 'semester' => $term->semester]);
        });
    }

    public function createClassroom(array $d): Classroom
    {
        return DB::transaction(function () use ($d) {
            $this->lockSchool();

            if (! AcademicTerm::where('year_name', $d['year_name'])->exists()) {
                $this->fail('year_name', 'Tahun ajaran ini belum punya semester. Buat semester dulu.');
            }

            if ($this->yearClosed($d['year_name'])) {
                $this->fail('year_name', 'Tahun ajaran ini sudah ditutup.');
            }

            if (Classroom::where('year_name', $d['year_name'])->where('name', $d['name'])->exists()) {
                $this->fail('name', 'Nama kelas sudah dipakai pada tahun ajaran ini.');
            }

            $class = Classroom::create($d);

            AuditLogger::record('academic.classroom_created', $class, ['year' => $d['year_name']]);

            return $class;
        });
    }

    public function createSubject(array $d): Subject
    {
        $subject = Subject::create($d);

        AuditLogger::record('academic.subject_created', $subject);

        return $subject;
    }

    public function assign(int $classroomId, int $subjectId, ?int $teacherMemberId): ClassSubject
    {
        return DB::transaction(function () use ($classroomId, $subjectId, $teacherMemberId) {
            // keduanya dicari dengan filter sekolah: ID sekolah lain menghasilkan 404
            $classroom = Classroom::findOrFail($classroomId);
            $subject = Subject::findOrFail($subjectId);

            if ($this->yearClosed($classroom->year_name)) {
                $this->fail('classroom', 'Tahun ajaran kelas ini sudah ditutup dan tidak dapat diubah.');
            }

            if ($teacherMemberId !== null) {
                $teacher = SchoolMember::where('school_id', Tenant::id())
                    ->where('role', 'teacher')->where('status', 'active')->find($teacherMemberId);

                if (! $teacher) {
                    $this->fail('teacher_member_id', 'Guru tidak valid di sekolah ini.');
                }
            }

            $link = ClassSubject::where('classroom_id', $classroom->id)->where('subject_id', $subject->id)
                ->lockForUpdate()->first()
                ?? new ClassSubject(['classroom_id' => $classroom->id, 'subject_id' => $subject->id]);

            $link->teacher_member_id = $teacherMemberId;
            $link->save();

            AuditLogger::record('academic.assigned', $link, ['classroom' => $classroom->id, 'subject' => $subject->id]);

            return $link;
        });
    }

    public function createEvent(array $d, int $userId): AcademicEvent
    {
        return DB::transaction(function () use ($d, $userId) {
            $this->lockSchool();

            if (! AcademicTerm::where('year_name', $d['year_name'])->exists()) {
                $this->fail('year_name', 'Tahun ajaran ini belum punya semester.');
            }

            if ($this->yearClosed($d['year_name'])) {
                $this->fail('year_name', 'Tahun ajaran ini sudah ditutup dan tidak dapat diubah.');
            }

            $event = AcademicEvent::create([
                'year_name' => $d['year_name'],
                'title' => $d['title'],
                'type' => $d['type'],
                'starts_on' => $d['starts_on'],
                'ends_on' => $d['ends_on'],
                'description' => $d['description'] ?? null,
                'created_by' => $userId,
            ]);

            AuditLogger::record('academic.event_created', $event, ['type' => $event->type, 'year' => $event->year_name]);

            return $event;
        });
    }

    public function deleteEvent(int $id): void
    {
        DB::transaction(function () use ($id) {
            $this->lockSchool();
            $event = AcademicEvent::findOrFail($id);

            if ($this->yearClosed($event->year_name)) {
                $this->fail('event', 'Agenda pada tahun ajaran yang sudah ditutup tidak dapat dihapus.');
            }

            AuditLogger::record('academic.event_deleted', $event, ['title' => $event->title]);
            $event->delete();
        });
    }

    public function enrollStudent(int $classroomId, int $studentMemberId, string $joinedOn, ?string $note, int $userId): ClassroomEnrollment
    {
        return DB::transaction(function () use ($classroomId, $studentMemberId, $joinedOn, $note, $userId) {
            $this->lockSchool();

            $classroom = Classroom::findOrFail($classroomId);

            if ($this->yearClosed($classroom->year_name)) {
                $this->fail('classroom', 'Tahun ajaran kelas ini sudah ditutup.');
            }

            $student = SchoolMember::where('school_id', Tenant::id())
                ->where('role', 'student')
                ->where('status', 'active')
                ->find($studentMemberId);

            if (! $student) {
                $this->fail('student_member_id', 'Siswa tidak valid atau tidak aktif di sekolah ini.');
            }

            $alreadyActive = ClassroomEnrollment::where('student_member_id', $student->id)
                ->where('year_name', $classroom->year_name)
                ->where('status', 'active')
                ->lockForUpdate()
                ->exists();

            if ($alreadyActive) {
                $this->fail('student_member_id', 'Siswa sudah terdaftar aktif di kelas pada tahun ajaran ini. Gunakan fitur pindah kelas.');
            }

            $enrollment = ClassroomEnrollment::create([
                'year_name' => $classroom->year_name,
                'classroom_id' => $classroom->id,
                'student_member_id' => $student->id,
                'status' => 'active',
                'joined_on' => $joinedOn,
                'note' => $note,
                'moved_by' => $userId,
            ]);

            AuditLogger::record('academic.student_enrolled', $enrollment, [
                'classroom' => $classroom->id,
                'student' => $student->id,
            ]);

            return $enrollment;
        });
    }

    public function transferStudent(int $enrollmentId, int $targetClassroomId, string $transferDate, ?string $note, int $userId): ClassroomEnrollment
    {
        return DB::transaction(function () use ($enrollmentId, $targetClassroomId, $transferDate, $note, $userId) {
            $this->lockSchool();

            $current = ClassroomEnrollment::lockForUpdate()->findOrFail($enrollmentId);

            if ($current->status !== 'active') {
                $this->fail('enrollment', 'Hanya keanggotaan aktif yang dapat dipindahkan.');
            }

            if ($this->yearClosed($current->year_name)) {
                $this->fail('enrollment', 'Tahun ajaran sudah ditutup dan tidak dapat diubah.');
            }

            $target = Classroom::findOrFail($targetClassroomId);

            if ($target->year_name !== $current->year_name) {
                $this->fail('target_classroom_id', 'Kelas tujuan harus berada pada tahun ajaran yang sama.');
            }

            if ($target->id === $current->classroom_id) {
                $this->fail('target_classroom_id', 'Kelas tujuan tidak boleh sama dengan kelas saat ini.');
            }

            if ($transferDate < $current->joined_on->toDateString()) {
                $this->fail('transfer_date', 'Tanggal pindah tidak boleh lebih awal dari tanggal masuk kelas.');
            }

            $current->status = 'transferred';
            $current->left_on = $transferDate;
            if ($note !== null && $note !== '') {
                $current->note = $note;
            }
            $current->moved_by = $userId;
            $current->save();

            $next = ClassroomEnrollment::create([
                'year_name' => $target->year_name,
                'classroom_id' => $target->id,
                'student_member_id' => $current->student_member_id,
                'status' => 'active',
                'joined_on' => $transferDate,
                'note' => $note,
                'moved_by' => $userId,
            ]);

            AuditLogger::record('academic.student_transferred', $next, [
                'from_classroom' => $current->classroom_id,
                'to_classroom' => $target->id,
                'student' => $current->student_member_id,
            ]);

            return $next;
        });
    }

    protected function lockSchool(): void
    {
        School::whereKey(Tenant::id())->lockForUpdate()->first();
    }

    protected function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}