<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\AcademicTerm;
use App\Models\Classroom;
use App\Models\SchoolMember;
use App\Models\Subject;
use App\Services\Academic\AcademicService;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class AcademicController extends Controller
{
    public function index(AcademicService $service)
    {
        $classrooms = Classroom::with(['classSubjects.subject:id,name', 'classSubjects.teacher.user:id,name'])
            ->orderByDesc('year_name')->orderBy('name')->limit(200)->get()
            ->map(fn ($c) => [
                'id' => $c->id,
                'year_name' => $c->year_name,
                'name' => $c->name,
                'grade' => $c->grade,
                'locked' => $service->yearClosed($c->year_name),
                'assignments' => $c->classSubjects->map(fn ($l) => [
                    'id' => $l->id,
                    'subject' => $l->subject->name,
                    'teacher' => $l->teacher?->user?->name,
                ])->values(),
            ]);

        return Inertia::render('School/Academic/Index', [
            'terms' => AcademicTerm::orderByDesc('year_name')->orderBy('semester')->get()->map(fn ($t) => [
                'id' => $t->id, 'year_name' => $t->year_name, 'semester' => $t->semester,
                'starts_on' => $t->starts_on->toDateString(), 'ends_on' => $t->ends_on->toDateString(),
                'status' => $t->status,
            ]),
            'classrooms' => $classrooms,
            'subjects' => Subject::orderBy('name')->get(['id', 'code', 'name']),
            'teachers' => SchoolMember::where('school_id', Tenant::id())
                ->where('role', 'teacher')->where('status', 'active')
                ->with('user:id,name')->limit(500)->get()
                ->map(fn ($m) => ['id' => $m->id, 'name' => $m->user->name]),
        ]);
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
}