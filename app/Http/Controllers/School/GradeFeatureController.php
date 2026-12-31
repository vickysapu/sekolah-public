<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\{AcademicTerm, AttendanceRecord, Classroom, ClassroomEnrollment, ClassSubject, GradeComponent, ReportCard, ReportTemplate, School, StudentGrade};
use App\Services\Academic\AcademicManagementService;
use App\Support\{Permissions, Tenant};
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Storage};
use Inertia\Inertia;

class GradeFeatureController extends Controller
{
    public function attendance(Request $request)
    {
        $cs = $this->classSubjects($request);
        $selected = $cs->firstWhere('id', $request->integer('class_subject_id'));
        $date = $request->input('date', now()->toDateString());

        return Inertia::render('School/Grades/Attendance', [
            'terms' => $this->terms(),
            'classSubjects' => $this->options($cs),
            'students' => $selected ? $this->students($selected->classroom_id) : [],
            'records' => $selected ? (object) AttendanceRecord::where('academic_term_id', $request->integer('academic_term_id'))
                ->where('class_subject_id', $selected->id)->whereDate('recorded_on', $date)
                ->pluck('status', 'student_member_id')->all() : (object) [],
            'statuses' => AttendanceRecord::STATUSES,
            'filters' => ['academic_term_id' => $request->integer('academic_term_id') ?: '', 'class_subject_id' => $selected?->id ?? '', 'date' => $date],
        ]);
    }

    public function attendanceBulk(Request $request, AcademicManagementService $service)
    {
        $data = $request->validate([
            'academic_term_id' => ['required', 'integer'],
            'class_subject_id' => ['required', 'integer'],
            'date' => ['required', 'date_format:Y-m-d'],
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.student_member_id' => ['required', 'integer'],
            'rows.*.status' => ['required', 'in:'.implode(',', AttendanceRecord::STATUSES)],
        ]);
        $member = $request->attributes->get('membership');

        DB::transaction(function () use ($data, $member, $request, $service) {
            foreach ($data['rows'] as $row) {
                $service->recordAttendance($member, $row + [
                    'academic_term_id' => $data['academic_term_id'],
                    'class_subject_id' => $data['class_subject_id'],
                    'recorded_on' => $data['date'],
                    'note' => null,
                ], $request->user()->id);
            }
        });

        return back()->with('status', 'Absensi disimpan.');
    }

    public function grades(Request $request)
    {
        $member = $request->attributes->get('membership');
        $cs = $this->classSubjects($request);
        $selected = $cs->firstWhere('id', $request->integer('class_subject_id'));
        $termId = $request->integer('academic_term_id');
        $components = $selected ? GradeComponent::where('academic_term_id', $termId)
            ->where('class_subject_id', $selected->id)->orderBy('id')->get(['id', 'name', 'weight']) : collect();
        abort_if($member->role === 'parent', 403);
        $isStudent = $member->role === 'student';

        return Inertia::render('School/Grades/Index', [
            'canManage' => Permissions::route($member, 'school.grades.store'),
            'canCorrect' => Permissions::route($member, 'school.grades.correct'),
            'terms' => $this->terms(),
            'classSubjects' => $this->options($cs),
            'components' => $components,
            'students' => $selected ? $this->students($selected->classroom_id)->when($isStudent, fn ($c) => $c->where('id', $member->id))->values() : [],
            'grades' => StudentGrade::whereIn('grade_component_id', $components->pluck('id'))
                ->when($isStudent, fn ($q) => $q->where('student_member_id', $member->id)->where('is_published', true))
                ->get(['id', 'grade_component_id', 'student_member_id', 'score', 'is_published']),
            'filters' => ['academic_term_id' => $termId ?: '', 'class_subject_id' => $selected?->id ?? ''],
        ]);
    }

    public function gradesBulk(Request $request, AcademicManagementService $service)
    {
        $data = $request->validate([
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.grade_component_id' => ['required', 'integer'],
            'rows.*.student_member_id' => ['required', 'integer'],
            'rows.*.score' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);
        $member = $request->attributes->get('membership');

        DB::transaction(function () use ($data, $member, $request, $service) {
            foreach ($data['rows'] as $r) {
                $service->saveGrade($member, $r['grade_component_id'], $r['student_member_id'], (float) $r['score'], null, $request->user()->id);
            }
        });

        return back()->with('status', 'Nilai disimpan.');
    }

    public function reports(Request $request)
    {
        $member = $request->attributes->get('membership');
        $cs = $this->classSubjects($request);
        $isStudent = $member->role === 'student';

        return Inertia::render('School/Grades/Reports', [
            'canManage' => Permissions::route($member, 'school.grades.store'),
            'terms' => $this->terms(),
            'classrooms' => $cs->unique('classroom_id')->map(fn ($c) => ['id' => $c->classroom_id, 'label' => "{$c->classroom->year_name} · {$c->classroom->name}"])->values(),
            'subjects' => $cs->pluck('subject')->unique('id')->values(),
            'statuses' => AttendanceRecord::STATUSES,
            'templates' => $this->templates(),
            'reportCards' => ReportCard::with(['term:id,year_name,semester', 'classroom:id,name', 'student.user:id,name'])
                ->when($isStudent, fn ($q) => $q->where('student_member_id', $member->id)->where('status', 'published'))
                ->when($member->role === 'parent', fn ($q) => $q->whereRaw('1 = 0'))
                ->when($member->role === 'teacher', fn ($q) => $q->whereIn('classroom_id', $cs->pluck('classroom_id')))
                ->orderByDesc('id')->limit(100)->get()
                ->map(fn ($r) => [
                    'id' => $r->id, 'student' => $r->student->user->name, 'classroom' => $r->classroom->name,
                    'term' => "{$r->term->year_name} · Sem {$r->term->semester}", 'average' => $r->final_average,
                    'status' => $r->status, 'pdf_url' => route('school.grades.report.pdf', $r->id),
                ]),
        ]);
    }

    public function reportsBulk(Request $request, AcademicManagementService $service)
    {
        $data = $request->validate([
            'academic_term_id' => ['required', 'integer'],
            'classroom_id' => ['required', 'integer'],
            'publish' => ['boolean'],
        ]);
        $this->allowClassroom($request, $data['classroom_id']);

        DB::transaction(function () use ($data, $request, $service) {
            foreach ($this->students($data['classroom_id']) as $s) {
                $service->generateReportCard($data['academic_term_id'], $data['classroom_id'], $s['id'], null, $request->user()->id, (bool) ($data['publish'] ?? false));
            }
        });

        return back()->with('status', 'Raport satu kelas berhasil dibuat.');
    }

    public function storeTemplate(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'image' => ['required', 'image', 'mimes:png', 'max:4096', 'dimensions:max_width=3000,max_height=4500'],
        ]);
        [$w, $h] = getimagesize($data['image']->getRealPath());

        ReportTemplate::create([
            'school_id' => Tenant::id(), 'name' => $data['name'], 'width' => $w, 'height' => $h, 'fields' => [],
            'image_path' => $data['image']->store('report-templates/'.Tenant::id(), 'local'),
        ]);

        return back()->with('status', 'Template diunggah. Sekarang atur posisi datanya.');
    }

    public function updateTemplate(int $id, Request $request)
    {
        $data = $request->validate([
            'fields' => ['present', 'array', 'max:80'],
            'fields.*.key' => ['required', 'string', 'max:60'],
            'fields.*.x' => ['required', 'numeric', 'between:0,100'],
            'fields.*.y' => ['required', 'numeric', 'between:0,100'],
            'fields.*.w' => ['required', 'numeric', 'between:5,100'],
            'fields.*.size' => ['required', 'numeric', 'between:5,48'],
            'fields.*.align' => ['required', 'in:left,center,right'],
        ]);
        $this->template($id)->update(['fields' => $data['fields']]);

        return back()->with('status', 'Template disimpan.');
    }

    public function destroyTemplate(int $id)
    {
        $t = $this->template($id);
        Storage::disk('local')->delete($t->image_path);
        $t->delete();

        return back()->with('status', 'Template dihapus.');
    }

    public function templateImage(int $id)
    {
        return Storage::disk('local')->response($this->template($id)->image_path);
    }

    public function generate(int $id, Request $request)
    {
        $data = $request->validate(['academic_term_id' => ['required', 'integer'], 'classroom_id' => ['required', 'integer']]);
        $this->allowClassroom($request, $data['classroom_id']);

        $t = $this->template($id);
        $term = AcademicTerm::findOrFail($data['academic_term_id']);
        $classroom = Classroom::findOrFail($data['classroom_id']);
        $school = School::findOrFail(Tenant::id());
        $students = $this->students($classroom->id);
        abort_if($students->isEmpty(), 422, 'Belum ada siswa aktif di kelas ini.');
        $ids = $students->pluck('id');

        $components = GradeComponent::with('classSubject.subject:id,name')->where('academic_term_id', $term->id)
            ->whereHas('classSubject', fn ($q) => $q->where('classroom_id', $classroom->id))->get();
        $grades = StudentGrade::whereIn('grade_component_id', $components->pluck('id'))
            ->whereIn('student_member_id', $ids)->where('is_published', true)->get()->groupBy('student_member_id');
        $attendance = AttendanceRecord::where('academic_term_id', $term->id)->whereIn('student_member_id', $ids)->get()->groupBy('student_member_id');
        $cards = ReportCard::where('academic_term_id', $term->id)->where('classroom_id', $classroom->id)->orderBy('id')->get()->keyBy('student_member_id');

        $pages = $students->map(function ($s) use ($components, $grades, $attendance, $cards, $term, $classroom, $school) {
            $mine = $grades->get($s['id'], collect())->keyBy('grade_component_id');
            $scores = $components->groupBy('classSubject.subject_id')->map(function ($list) use ($mine) {
                $done = $list->filter(fn ($c) => $mine->has($c->id));
                $weight = $done->sum('weight');

                return [
                    'id' => $list->first()->classSubject->subject_id,
                    'name' => $list->first()->classSubject->subject->name,
                    'score' => $weight ? round($done->sum(fn ($c) => $mine[$c->id]->score * $c->weight) / $weight, 1) : null,
                ];
            })->values();
            $values = [
                'student' => $s['name'], 'nis' => $s['nis'], 'classroom' => $classroom->name,
                'school' => $school->name, 'year' => $term->year_name, 'semester' => $term->semester,
                'date' => now()->translatedFormat('d F Y'),
                'average' => $cards->get($s['id'])?->final_average ?? ($scores->whereNotNull('score')->isEmpty() ? '-' : round($scores->whereNotNull('score')->avg('score'), 1)),
                'note' => $cards->get($s['id'])?->teacher_note,
                'table' => $scores->map(fn ($x) => [$x['name'], $x['score'] ?? '-'])->all(),
            ];
            foreach ($scores as $x) {
                $values["subject:{$x['id']}"] = $x['score'] ?? '-';
            }
            foreach (AttendanceRecord::STATUSES as $status) {
                $values["att:{$status}"] = $attendance->get($s['id'], collect())->where('status', $status)->count();
            }

            return $values;
        });

        $width = 595;
        $height = round($width * $t->height / $t->width, 2);
        $image = 'data:image/png;base64,'.base64_encode(Storage::disk('local')->get($t->image_path));

        return Pdf::loadView('pdf.template', compact('pages', 'image', 'width', 'height') + ['fields' => $t->fields])
            ->setPaper([0, 0, $width, $height])->download('dokumen-'.$classroom->id.'.pdf');
    }

    private function classSubjects(Request $request)
    {
        $member = $request->attributes->get('membership');

        return ClassSubject::with(['classroom:id,name,year_name', 'subject:id,name'])
            ->when($member->role === 'teacher', fn ($q) => $q->where('teacher_member_id', $member->id))
            ->when($member->role === 'student', fn ($q) => $q->whereIn('classroom_id',
                ClassroomEnrollment::where('student_member_id', $member->id)->where('status', 'active')->pluck('classroom_id')))
            ->get();
    }

    private function allowClassroom(Request $request, int $id): void
    {
        abort_if($request->attributes->get('membership')->role === 'student', 403);
        abort_unless($this->classSubjects($request)->contains('classroom_id', $id), 403);
    }

    private function options($cs)
    {
        return $cs->map(fn ($c) => ['id' => $c->id, 'label' => "{$c->classroom->year_name} · {$c->classroom->name} — {$c->subject->name}"])->values();
    }

    private function students(int $classroomId)
    {
        return ClassroomEnrollment::with('student.user:id,name')->where('classroom_id', $classroomId)->where('status', 'active')->get()
            ->map(fn ($e) => ['id' => $e->student_member_id, 'name' => $e->student->user->name, 'nis' => $e->student->nis])
            ->sortBy('name')->values();
    }

    private function terms()
    {
        return AcademicTerm::orderByDesc('year_name')->orderBy('semester')->get(['id', 'year_name', 'semester']);
    }

    private function templates()
    {
        return ReportTemplate::where('school_id', Tenant::id())->orderByDesc('id')->get(['id', 'name', 'width', 'height', 'fields']);
    }

    private function template(int $id): ReportTemplate
    {
        return ReportTemplate::where('school_id', Tenant::id())->findOrFail($id);
    }
}
