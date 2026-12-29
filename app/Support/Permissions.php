<?php

namespace App\Support;

use App\Models\SchoolMember;
use App\Models\SchoolRole;
use Illuminate\Support\Facades\Route;

class Permissions
{
    /** Permission yang dideklarasikan di config. Aman dipakai saat boot (tanpa database). */
    public static function all(): array
    {
        return array_values(array_unique(array_merge(...array_values(config('permissions.roles')))));
    }

    /** Config ditambah permission yang dipakai middleware route tetapi belum dideklarasikan. */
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

    /** Batas atas permission per tipe dasar. Tidak bisa dilampaui lewat UI. */
    public static function grantable(string $baseType): array
    {
        return match ($baseType) {
            'student', 'parent' => config("permissions.roles.$baseType"),
            default => array_values(array_diff(self::registry(), config('permissions.self_service'))),
        };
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
            return self::grantable('admin'); // terkunci penuh agar sekolah tidak bisa kehilangan akses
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

        // Anggota lama tanpa school_role_id memakai role bawaan sesuai tipe dasarnya.
        return $member->school_role_id
            ? $query->find($member->school_role_id) ?? new SchoolRole(['permissions' => []])
            : $query->where('key', $member->role)->first();
    }
}
