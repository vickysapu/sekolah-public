<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\AcademicEvent;
use App\Models\AcademicTerm;
use App\Models\Classroom;
use App\Models\ClassroomEnrollment;
use App\Models\SchoolMember;
use App\Models\Subject;
use App\Services\Academic\AcademicService;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class AcademicController extends Controller
{
    /** Fitur 1: tahun ajaran dan semester */
    public function index()
    {
        return Inertia::render('School/Academic/Index', [
            'terms' => AcademicTerm::orderByDesc('year_name')->orderBy('semester')->get()->map(fn ($t) => [
                'id' => $t->id, 'year_name' => $t->year_name, 'semester' => $t->semester,
                'starts_on' => $t->starts_on->toDateString(), 'ends_on' => $t->ends_on->toDateString(),
                'status' => $t->status,
            ]),
        ]);
    }

    /** Fitur 2: kelas */
    public function classrooms(AcademicService $service)
    {
        return Inertia::render('School/Academic/Classrooms', [
            'classrooms' => $this->classroomList($service),
        ]);
    }

    /** Fitur 3: mata pelajaran */
    public function subjects()
    {
        return Inertia::render('School/Academic/Subjects', [
            'subjects' => Subject::orderBy('name')->get(['id', 'code', 'name']),
        ]);
    }
    
    /** Fitur 3: penugasan guru */
    public function assignments(AcademicService $service)
    {
        return Inertia::render('School/Academic/Assignments', [
            'classrooms' => $this->classroomList($service),
            'subjects' => Subject::orderBy('name')->get(['id', 'name']),
            'teachers' => $this->members('teacher'),
        ]);
    }

    /** Fitur 4: kalender akademik */
    public function calendar(AcademicService $service)
    {
        return Inertia::render('School/Academic/Calendar', [
            'events' => AcademicEvent::orderByDesc('starts_on')->limit(200)->get()->map(fn ($e) => [
                'id' => $e->id,
                'year_name' => $e->year_name,
                'title' => $e->title,
                'type' => $e->type,
                'starts_on' => $e->starts_on->toDateString(),
                'ends_on' => $e->ends_on->toDateString(),
                'description' => $e->description,
                'locked' => $service->yearClosed($e->year_name),
            ]),
        ]);
    }

    /** Fitur 5: keanggotaan siswa dan riwayat kelas */
    public function enrollments(AcademicService $service)
    {
        return Inertia::render('School/Academic/Enrollments', [
            'classrooms' => $this->classroomList($service),
            'students' => $this->members('student'),
            'enrollments' => ClassroomEnrollment::with(['classroom:id,name,year_name', 'student.user:id,name'])
                ->orderByDesc('id')->limit(300)->get()
                ->map(fn ($en) => [
                    'id' => $en->id,
                    'year_name' => $en->year_name,
                    'classroom_id' => $en->classroom_id,
                    'classroom_name' => $en->classroom->name,
                    'student_name' => $en->student->user->name,
                    'student_nis' => $en->student->nis,
                    'status' => $en->status,
                    'joined_on' => $en->joined_on->toDateString(),
                    'left_on' => $en->left_on?->toDateString(),
                    'note' => $en->note,
                    'locked' => $service->yearClosed($en->year_name),
                ]),
        ]);
    }

    private function classroomList(AcademicService $service)
    {
        return Classroom::with(['classSubjects.subject:id,name', 'classSubjects.teacher.user:id,name'])
            ->withCount(['enrollments as active_students_count' => fn ($q) => $q->where('status', 'active')])
            ->orderByDesc('year_name')->orderBy('name')->limit(200)->get()
            ->map(fn ($c) => [
                'id' => $c->id,
                'year_name' => $c->year_name,
                'name' => $c->name,
                'grade' => $c->grade,
                'locked' => $service->yearClosed($c->year_name),
                'active_students_count' => $c->active_students_count,
                'assignments' => $c->classSubjects->map(fn ($l) => [
                    'id' => $l->id,
                    'subject' => $l->subject->name,
                    'teacher' => $l->teacher?->user?->name,
                ])->values(),
            ]);
    }

    private function members(string $role)
    {
        return SchoolMember::where('school_id', Tenant::id())
            ->where('role', $role)->where('status', 'active')
            ->with('user:id,name')->limit(500)->get()
            ->map(fn ($m) => ['id' => $m->id, 'name' => $m->user->name, 'nis' => $m->nis]);
    }


    public function storeTerm(Request $request, AcademicService $service)
    {
        $data = $request->validate([
            'year_name' => ['bail', 'required', 'regex:/^\d{4}\/\d{4}$/', function ($attr, $value, $fail) {
                [$a, $b] = explode('/', $value);
                if ((int) $b !== (int) $a + 1) {
                    $fail('Tahun ajaran harus berurutan, contoh 2026/2027.');
                }
            }],
            'semester' => ['required', Rule::in([1, 2])],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after:starts_on'],
        ]);

        $service->createTerm($data);

        return back()->with('status', 'Semester dibuat.');
    }

    public function activateTerm(int $id, AcademicService $service)
    {
        $service->activateTerm($id);

        return back()->with('status', 'Semester diaktifkan.');
    }

    public function closeTerm(int $id, AcademicService $service)
    {
        $service->closeTerm($id);

        return back()->with('status', 'Semester ditutup.');
    }

    public function storeClassroom(Request $request, AcademicService $service)
    {
        $data = $request->validate([
            'year_name' => ['required', 'regex:/^\d{4}\/\d{4}$/'],
            'name' => ['required', 'string', 'max:50'],
            'grade' => ['required', 'string', 'max:10'],
        ]);

        $service->createClassroom($data);

        return back()->with('status', 'Kelas dibuat.');
    }

    public function storeSubject(Request $request, AcademicService $service)
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);

        $data = $request->validate([
            'code' => ['required', 'regex:/^[A-Z0-9._-]{2,20}$/',
                Rule::unique('subjects', 'code')->where('school_id', Tenant::id())],
            'name' => ['required', 'string', 'max:100'],
        ]);

        $service->createSubject($data);

        return back()->with('status', 'Mata pelajaran dibuat.');
    }

    public function assign(int $id, Request $request, AcademicService $service)
    {
        $data = $request->validate([
            'subject_id' => ['required', 'integer'],
            'teacher_member_id' => ['nullable', 'integer'],
        ]);

        $service->assign($id, $data['subject_id'], $data['teacher_member_id'] ?? null);

        return back()->with('status', 'Penugasan disimpan.');
    }

    public function storeEvent(Request $request, AcademicService $service)
    {
        $data = $request->validate([
            'year_name' => ['required', 'regex:/^\d{4}\/\d{4}$/'],
            'title' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::in(AcademicEvent::TYPES)],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $service->createEvent($data, $request->user()->id);

        return back()->with('status', 'Agenda kalender akademik ditambahkan.');
    }

    public function destroyEvent(int $id, AcademicService $service)
    {
        $service->deleteEvent($id);

        return back()->with('status', 'Agenda kalender akademik dihapus.');
    }

    public function enrollStudent(int $id, Request $request, AcademicService $service)
    {
        $data = $request->validate([
            'student_member_id' => ['required', 'integer'],
            'joined_on' => ['required', 'date_format:Y-m-d'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $service->enrollStudent($id, $data['student_member_id'], $data['joined_on'], $data['note'] ?? null, $request->user()->id);

        return back()->with('status', 'Siswa dimasukkan ke kelas.');
    }

    public function transferStudent(int $id, Request $request, AcademicService $service)
    {
        $data = $request->validate([
            'target_classroom_id' => ['required', 'integer'],
            'transfer_date' => ['required', 'date_format:Y-m-d'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $service->transferStudent($id, $data['target_classroom_id'], $data['transfer_date'], $data['note'] ?? null, $request->user()->id);

        return back()->with('status', 'Siswa dipindahkan ke kelas baru.');
    }
}
