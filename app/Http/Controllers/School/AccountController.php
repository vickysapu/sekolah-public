<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAccountRequest;
use App\Models\School;
use App\Models\SchoolMember;
use App\Models\SchoolRole;
use App\Services\Accounts\AccountService;
use App\Services\AuditLogger;
use App\Services\Roles\RoleService;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class AccountController extends Controller
{
    public function index(Request $request, RoleService $roles)
    {
        $roles->ensureSystemRoles(Tenant::id());
        $actor = $request->attributes->get('membership');
        $all = SchoolRole::all();

        $members = SchoolMember::query()
            ->where('school_id', Tenant::id())
            ->with(['user:id,name,email,username,status', 'schoolRole'])
            ->latest()
            ->paginate(20)
            ->through(fn ($m) => [
                'id' => $m->id,
                'name' => $m->user->name,
                'email' => $m->user->email,
                'username' => $m->user->username,
                'role' => $m->schoolRole?->name ?? $all->firstWhere('key', $m->role)?->name ?? $m->role,
                'nis' => $m->nis,
                'status' => $m->status,
                'user_status' => $m->user->status,
            ]);

        return Inertia::render('School/Accounts/Index', [
            'members' => $members,
            'roles' => $all->filter(fn ($r) => $roles->canAssign($actor, $r))
                ->map(fn ($r) => $r->only(['key', 'name', 'base_type']))->values(),
        ]);
    }

    public function store(StoreAccountRequest $request, AccountService $service)
    {
        $service->create(School::findOrFail(Tenant::id()), $request->validated(), $request->validated('role'));

        return back()->with('status', $service->inviteFailed
            ? 'Akun dibuat, tetapi email gagal terkirim. Gunakan tombol Kirim ulang undangan.'
            : 'Akun dibuat.');
    }

    public function status(Request $request, int $id)
    {
        $data = $request->validate(['status' => ['required', Rule::in(['active', 'suspended'])]]);
        $member = $this->target($request, $id);

        if ($member->user_id === $request->user()->id) {
            throw ValidationException::withMessages(['status' => 'Anda tidak dapat mengubah status akun sendiri.']);
        }

        AuditLogger::record('account.status_changed', $member, ['from' => $member->status, 'to' => $data['status']]);
        $member->update(['status' => $data['status']]);

        return back()->with('status', 'Status akun diperbarui.');
    }

    public function resend(Request $request, int $id, AccountService $service)
    {
        $member = $this->target($request, $id);

        if ($member->user->status !== 'invited') {
            throw ValidationException::withMessages(['status' => 'Akun ini sudah aktif.']);
        }

        $service->invite($member->user, School::findOrFail(Tenant::id()));
        AuditLogger::record('account.invitation_resent', $member);

        return back()->with('status', 'Undangan dikirim ulang.');
    }

    /** Anggota di sekolah aktif; akun admin hanya boleh disentuh oleh admin. */
    private function target(Request $request, int $id): SchoolMember
    {
        $member = SchoolMember::where('school_id', Tenant::id())->findOrFail($id);
        abort_if($member->role === 'admin' && $request->attributes->get('membership')->role !== 'admin', 403);

        return $member;
    }
}
