<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\ClassSubject;
use App\Models\ClassroomEnrollment;
use App\Models\SchoolMember;
use App\Services\Learning\StudentProgressService;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ProgressController extends Controller
{
    public function index(Request $request, StudentProgressService $service)
    {
        $member = $request->attributes->get('membership');
        $isStudent = $member->role === 'student';
        $teacherId = $member->role === 'teacher' ? $member->id : null;

        $students = SchoolMember::where('school_id', Tenant::id())->where('role', 'student');

        if ($teacherId) {
            $classIds = ClassSubject::where('teacher_member_id', $teacherId)->pluck('classroom_id');
            $allowed = ClassroomEnrollment::whereIn('classroom_id', $classIds)->where('status', 'active')
                ->pluck('student_member_id')->all();
        }

        $selectedId = $isStudent ? $member->id : $request->integer('student_id');
        $student = null;

        if ($selectedId) {
            $student = (clone $students)->with('user:id,name')->findOrFail($selectedId);
            abort_if($teacherId && ! in_array($student->id, $allowed, true), 403);
        }

        return Inertia::render('School/Progress/Index', [
            'students' => $isStudent ? [] : $students
                ->when($teacherId, fn ($q) => $q->whereIn('id', $allowed))
                ->with('user:id,name')->limit(500)->get()
                ->map(fn ($s) => ['id' => $s->id, 'name' => $s->user->name]),
            'selectedId' => $student?->id,
            'studentName' => $student?->user->name,
            'summary' => $student ? $service->summaryForStudent($student, $teacherId) : [],
        ]);
    }
}