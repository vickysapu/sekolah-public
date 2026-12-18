<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;

class SchoolSelectController extends Controller
{
    public function index(Request $request)
    {
        $memberships = $this->active($request);

        if ($memberships->count() === 1) {
            $request->session()->put('school_id', $memberships->first()->school_id);

            return redirect()->route('dashboard');
        }

        return Inertia::render('SelectSchool', [
            'schools' => $memberships->map(fn ($m) => [
                'id' => $m->school_id,
                'name' => $m->school->name,
                'role' => $m->role,
            ])->unique('id')->values(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['school_id' => ['required', 'integer']]);

        // hanya sekolah tempat pengguna benar-benar menjadi anggota aktif
        abort_unless($this->active($request)->contains('school_id', $data['school_id']), 403);

        $request->session()->put('school_id', $data['school_id']);

        return redirect()->route('dashboard');
    }

    protected function active(Request $request)
    {
        return $request->user()->memberships()
            ->with('school')
            ->where('status', 'active')
            ->whereHas('school', fn ($q) => $q->where('status', 'active'))
            ->get();
    }
}