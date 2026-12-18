<?php

namespace App\Services\Auth;

use App\Models\SchoolMember;
use App\Models\User;

class LoginResolver
{
    public function find(string $login): ?User
    {
        if ($login === '') {
            return null;
        }

        if (str_contains($login, '@')) {
            return User::where('email', $login)->first();
        }

        $user = User::where('username', $login)->first();

        if ($user || ! config('sekolah.login_with_nis')) {
            return $user;
        }

        return $this->findByNis($login);
    }

    /** NIS bisa sama antar sekolah: hanya diterima bila cocok dengan tepat satu murid aktif. */
    protected function findByNis(string $nis): ?User
    {
        $ids = SchoolMember::query()
            ->where('nis', $nis)
            ->where('role', 'student')
            ->where('status', 'active')
            ->whereHas('school', fn ($q) => $q->where('status', 'active'))
            ->pluck('user_id')
            ->unique();

        return $ids->count() === 1 ? User::find($ids->first()) : null;
    }
}