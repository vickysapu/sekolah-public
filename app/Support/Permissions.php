<?php

namespace App\Support;

use App\Models\SchoolMember;
use App\Models\SchoolRole;
use Illuminate\Support\Facades\Route;

class Permissions
{
    public const EDITABLE_ROLES = ['teacher', 'student', 'parent'];

    public static function all(): array
    {
        return array_values(array_unique(array_merge(...array_values(config('permissions.roles')))));
    }

    public static function registry(): array
    {
        $fromRoutes = [];
        foreach (Route::getRoutes() as $route) {
            foreach ($route->gatherMiddleware() as $m) {
                if (is_string($m) && str_starts_with($m, 'permission:')) {
                    array_push($fromRoutes, ...explode(',', substr($m, 11)));
                }
            }
        }

        return array_values(array_unique(array_merge(self::all(), $fromRoutes)));
    }

    public static function grantable(string $baseType): array
    {
        return match ($baseType) {
            'student', 'parent' => config("permissions.roles.$baseType"),
            default => array_values(array_diff(self::registry(), config('permissions.self_service'))),
        };
    }

    public static function assignable(string $role): array
    {
        return array_values(array_diff(self::grantable($role), config('permissions.sensitive')));
    }

    public static function roleHas(string $role, string $permission): bool
    {
        return in_array($permission, config("permissions.roles.$role", []), true);
    }

    public static function forMember(?SchoolMember $member): array
    {
        if ($member === null || $member->status !== 'active') {
            return [];
        }

        if ($member->role === 'admin') {
            return self::grantable('admin');
        }

        $role = self::roleOf($member);
        $granted = $role ? $role->permissions : config("permissions.roles.{$member->role}", []);

        return array_values(array_intersect($granted, self::grantable($member->role)));
    }

    public static function allows(?SchoolMember $member, string $permission): bool
    {
        return in_array($permission, self::forMember($member), true);
    }

    protected static function roleOf(SchoolMember $member): ?SchoolRole
    {
        $query = SchoolRole::withoutGlobalScopes()->where('school_id', $member->school_id);

        return $member->school_role_id
            ? $query->find($member->school_role_id) ?? new SchoolRole(['permissions' => []])
            : $query->where('key', $member->role)->first();
    }
}