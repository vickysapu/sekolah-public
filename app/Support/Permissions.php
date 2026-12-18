<?php

namespace App\Support;

use App\Models\SchoolMember;

class Permissions
{
    public static function all(): array
    {
        return array_values(array_unique(array_merge(...array_values(config('permissions.roles')))));
    }

    public static function roleHas(string $role, string $permission): bool
    {
        return in_array($permission, config("permissions.roles.$role", []), true);
    }

    public static function allows(?SchoolMember $member, string $permission): bool
    {
        return $member !== null
            && $member->status === 'active'
            && self::roleHas($member->role, $permission);
    }
}