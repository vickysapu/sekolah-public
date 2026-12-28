<?php

namespace App\Support;

use App\Models\SchoolMember;

class Permissions
{
    public const EDITABLE_ROLES = ['teacher', 'student', 'parent'];

    public static function all(): array
    {
        return array_values(array_unique(array_merge(...array_values(config('permissions.roles')))));
    }

    public static function roleHas(string $role, string $permission): bool
    {
        return in_array($permission, config("permissions.roles.$role", []), true);
    }

    public static function assignable(string $role): array
    {
        return array_values(array_diff(
            array_unique(array_merge(config("permissions.roles.$role", []), config("permissions.optional.$role", []))),
            config('permissions.sensitive', [])
        ));
    }

    public static function allows(?SchoolMember $member, string $permission): bool
    {
        if ($member === null || $member->status !== 'active') {
            return false;
        }

        if (in_array($member->role, self::EDITABLE_ROLES, true) && in_array($permission, self::assignable($member->role), true)) {
            $overrides = $member->school?->settings['role_permissions'][$member->role] ?? [];

            return (bool) ($overrides[$permission] ?? self::roleHas($member->role, $permission));
        }

        return self::roleHas($member->role, $permission);
    }

    public static function forMember(?SchoolMember $member): array
    {
        return array_values(array_filter(self::all(), fn ($permission) => self::allows($member, $permission)));
    }
}
