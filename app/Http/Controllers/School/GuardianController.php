<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\SchoolMember;
use App\Models\StudentGuardian;
use App\Services\Guardians\GuardianService;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class GuardianController extends Controller
{
    public function index()
    {
        $links = StudentGuardian::with(['studentMember.user:id,name', 'parentMember.user:id,name'])
            ->latest('id')
            ->paginate(20)
            ->through(fn ($g) => [
                'id' => $g->id,
                'student' => $g->studentMember->user->name,
                'parent' => $g->parentMember->user->name,
                'relation' => $g->relation,
                'status' => $g->status,
            ]);

        return Inertia::render('School/Guardians/Index', [
            'links' => $links,
            'students' => $this->options('student'),
            'parents' => $this->options('parent'),
            'relations' => StudentGuardian::RELATIONS,
        ]);
    }

    public function store(Request $request, GuardianService $service)
    {
        $data = $request->validate([
            'student_member_id' => ['required', 'integer'],
            'parent_member_id' => ['required', 'integer'],
            'relation' => ['required', Rule::in(StudentGuardian::RELATIONS)],
        ]);

        $service->link($data['student_member_id'], $data['parent_member_id'], $data['relation']);

        return back()->with('status', 'Relasi dibuat, menunggu verifikasi.');
    }

    public function verify(int $id, Request $request, GuardianService $service)
    {
        $service->verify(StudentGuardian::findOrFail($id), $request->user()->id);

        return back()->with('status', 'Relasi diverifikasi.');
    }

    public function revoke(int $id, GuardianService $service)
    {
        $service->revoke(StudentGuardian::findOrFail($id));

        return back()->with('status', 'Relasi dicabut.');
    }

    protected function options(string $role)
    {
        return SchoolMember::where('school_id', Tenant::id())
            ->where('role', $role)->where('status', 'active')
            ->with('user:id,name')->limit(500)->get()
            ->map(fn ($m) => ['id' => $m->id, 'name' => $m->user->name.($m->nis ? " ({$m->nis})" : '')]);
    }
}