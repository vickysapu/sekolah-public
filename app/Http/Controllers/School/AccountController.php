<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAccountRequest;
use App\Models\School;
use App\Models\SchoolMember;
use App\Services\Accounts\AccountService;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class AccountController extends Controller
{
    public function index()
    {
        $members = SchoolMember::query()
            ->where('school_id', Tenant::id())
            ->with('user:id,name,email,username,status')
            ->latest()
            ->paginate(20)
            ->through(fn ($m) => [
                'id' => $m->id,
                'name' => $m->user->name,
                'email' => $m->user->email,
                'username' => $m->user->username,
                'role' => $m->role,
                'nis' => $m->nis,
                'status' => $m->status,
                'user_status' => $m->user->status,
            ]);

        return Inertia::render('School/Accounts/Index', ['members' => $members]);
    }

    public function store(StoreAccountRequest $request, AccountService $service)
    {
        $service->create(School::findOrFail(Tenant::id()), $request->validated(), $request->validated('role'));

        return back()->with('status', 'Akun dibuat.');
    }

    public function status(Request $request, int $id)
    {
        $data = $request->validate(['status' => ['required', Rule::in(['active', 'suspended'])]]);

        // dicari di dalam sekolah aktif: ID milik sekolah lain menghasilkan 404
        $member = SchoolMember::where('school_id', Tenant::id())->findOrFail($id);

        if ($member->user_id === $request->user()->id) {
            throw ValidationException::withMessages(['status' => 'Anda tidak dapat mengubah status akun sendiri.']);
        }

        \App\Services\AuditLogger::record('account.status_changed', $member, [
            'from' => $member->status, 'to' => $data['status'],
        ]);

        $member->update(['status' => $data['status']]);

        return back()->with('status', 'Status akun diperbarui.');
    }
}