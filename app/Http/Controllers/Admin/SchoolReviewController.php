<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Services\Schools\SchoolReviewService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class SchoolReviewController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');

        $schools = School::query()
            ->when(in_array($status, School::STATUSES, true), fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString()
            ->through(fn ($s) => $s->only(['id', 'name', 'code', 'npsn', 'level', 'status', 'created_at']));

        return Inertia::render('Admin/Schools/Index', [
            'schools' => $schools,
            'filters' => ['status' => $status],
            'statuses' => School::STATUSES,
        ]);
    }

    public function show(School $school, SchoolReviewService $review)
    {
        $school->load('members.user:id,name,email,username');

        return Inertia::render('Admin/Schools/Show', [
            'school' => $school->only(['id', 'name', 'code', 'npsn', 'level', 'status', 'profile']),
            // path file tidak dikirim ke frontend
            'documents' => collect($school->documents ?? [])
                ->map(fn ($d, $i) => ['index' => $i, 'name' => $d['name'], 'size' => $d['size']])
                ->values(),
            'members' => $school->members->map(fn ($m) => [
                'name' => $m->user->name,
                'email' => $m->user->email,
                'username' => $m->user->username,
                'role' => $m->role,
                'status' => $m->status,
            ]),
            'actions' => $review->availableActions($school),
        ]);
    }

    public function transition(Request $request, School $school, SchoolReviewService $review)
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(array_keys(SchoolReviewService::ACTIONS))],
            'note' => ['required_if:action,reject,revise', 'nullable', 'string', 'max:1000'],
        ]);

        $review->transition($school, $data['action'], $data['note'] ?? null, $request->user());

        return back()->with('status', 'Status sekolah diperbarui.');
    }

    public function document(School $school, string $index)
    {
        $doc = ($school->documents ?? [])[(int) $index] ?? null;

        abort_if(! $doc || ! Storage::disk('local')->exists($doc['path']), 404);

        return Storage::disk('local')->download(
            $doc['path'],
            'dokumen-'.((int) $index + 1).'.'.pathinfo($doc['path'], PATHINFO_EXTENSION)
        );
    }
}