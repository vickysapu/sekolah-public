<?php

namespace App\Services\Accounts;

use App\Models\School;
use App\Models\SchoolMember;
use App\Models\User;
use App\Notifications\AccountInvitation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AccountService
{
    public const ROLES = ['teacher', 'student', 'parent'];

    public function create(School $school, array $data, string $role): SchoolMember
    {
        abort_unless(in_array($role, self::ROLES, true), 422);

        $invite = null;

        $member = DB::transaction(function () use ($school, $data, $role, &$invite) {
            $user = User::where('email', $data['email'])->first();

            if (! $user) {
                $user = new User([
                    'name' => $data['name'],
                    'username' => $this->generateUsername($school, $data['name'], $data['nis'] ?? null),
                    'email' => $data['email'],
                    'password' => Hash::make(Str::random(40)), // tidak diketahui siapa pun
                ]);
                $user->status = 'invited';
                $user->save();
                $invite = $user;
            }

            $exists = SchoolMember::where('school_id', $school->id)
                ->where('user_id', $user->id)->where('role', $role)->exists();

            if ($exists) {
                throw ValidationException::withMessages(['email' => 'Akun ini sudah terdaftar dengan role yang sama di sekolah Anda.']);
            }

            return $school->members()->create([
                'user_id' => $user->id,
                'role' => $role,
                'nis' => $role === 'student' ? ($data['nis'] ?? null) : null,
                'status' => 'active',
            ]);
        });

        if ($invite) {
            $token = Password::broker('invitations')->createToken($invite);
            $invite->notify(new AccountInvitation($token, $school));
        }

        \App\Services\AuditLogger::record('account.created', $member, ['role' => $role], $school->id);
        
        return $member;
    }

    protected function generateUsername(School $school, string $name, ?string $nis): string
    {
        $base = $nis
            ? Str::slug($nis, '.').'.'.$school->code
            : Str::slug($name, '.');

        $base = Str::limit(trim($base, '.'), 24, '');
        $base = strlen($base) >= 3 ? $base : 'user'.$base;

        $username = $base;
        $i = 1;
        while (User::where('username', $username)->exists()) {
            $username = $base.$i++;
        }

        return $username; // hanya a-z, 0-9, titik: tidak pernah mengandung @
    }
}