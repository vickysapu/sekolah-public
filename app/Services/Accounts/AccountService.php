<?php

namespace App\Services\Accounts;

use App\Models\School;
use App\Models\SchoolMember;
use App\Models\SchoolRole;
use App\Models\User;
use App\Notifications\AccountInvitation;
use App\Services\AuditLogger;
use App\Services\Roles\RoleService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AccountService
{
    public function __construct(private RoleService $roles)
    {
    }

    /** Cari role sekolah berdasarkan key atau nama (tidak peka huruf besar). */
    public function findRole(School $school, string $value): ?SchoolRole
    {
        $this->roles->ensureSystemRoles($school->id);
        $value = Str::lower(trim($value));

        return SchoolRole::withoutGlobalScopes()->where('school_id', $school->id)->get()
            ->first(fn ($r) => $r->key === $value || Str::lower($r->name) === $value);
    }

    public function create(School $school, array $data, string $roleKey): SchoolMember
    {
        $role = $this->findRole($school, $roleKey);
        abort_unless($role && $role->key !== 'admin', 422);

        $invite = null;

        $member = DB::transaction(function () use ($school, $data, $role, &$invite) {
            $user = User::where('email', $data['email'])->first();

            if (! $user) {
                $user = new User([
                    'name' => $data['name'],
                    'username' => $this->generateUsername($school, $data['name'], $data['nis'] ?? null),
                    'email' => $data['email'],
                    'password' => Hash::make(Str::random(40)),
                ]);
                $user->status = 'invited';
                $user->save();
                $invite = $user;
            }

            if (SchoolMember::where('school_id', $school->id)->where('user_id', $user->id)->where('role', $role->base_type)->exists()) {
                throw ValidationException::withMessages(['email' => 'Akun ini sudah terdaftar dengan tipe role yang sama di sekolah Anda.']);
            }

            return $school->members()->create([
                'user_id' => $user->id,
                'role' => $role->base_type,
                'school_role_id' => $role->id,
                'nis' => $role->base_type === 'student' ? ($data['nis'] ?? null) : null,
                'status' => 'active',
            ]);
        });

        if ($invite) {
            $this->invite($invite, $school);
        }

        AuditLogger::record('account.created', $member, ['role' => $role->key], $school->id);

        return $member;
    }

    public function invite(User $user, School $school): void
    {
        $token = Password::broker('invitations')->createToken($user);
        $user->notify(new AccountInvitation($token, $school));
    }

    public bool $inviteFailed = false;

    public function sendInvitation(User $user, School $school): bool
    {
        try {
            $token = Password::broker('invitations')->createToken($user);
            $user->notify(new AccountInvitation($token, $school));

            return true;
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }

    protected function generateUsername(School $school, string $name, ?string $nis): string
    {
        $base = $nis ? Str::slug($nis, '.').'.'.$school->code : Str::slug($name, '.');
        $base = Str::limit(trim($base, '.'), 24, '');
        $base = strlen($base) >= 3 ? $base : 'user'.$base;

        $username = $base;
        $i = 1;
        while (User::where('username', $username)->exists()) {
            $username = $base.$i++;
        }

        return $username;
    }
}
