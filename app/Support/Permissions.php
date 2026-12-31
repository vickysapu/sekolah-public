<?php
namespace App\Support;

use App\Models\{SchoolMember, SchoolRole};
use Illuminate\Support\Facades\DB;

/** Semua permission dan arah route-nya dibaca dari database. */
class Permissions
{
    public static function all(): array
    {
        return DB::table('permissions')->orderBy('group')->orderBy('name')->pluck('name')->all();
    }

    public static function registry(): array { return self::all(); }

    public static function grantable(?string $baseType = null): array { return self::all(); }

    /** @return array<string,string> route => permission */
    public static function routeMap(): array
    {
        return DB::table('permission_routes as r')->join('permissions as p', 'p.id', '=', 'r.permission_id')
            ->pluck('p.name', 'r.route_name')->all();
    }

    public static function forMember(?SchoolMember $member): array
    {
        if ($member === null || $member->status !== 'active') {
            return [];
        }
        // pemilik sekolah: satu-satunya yang penuh, agar ada yang bisa membuat role
        if ($member->role === 'admin') {
            return self::all();
        }
        $role = $member->school_role_id
            ? SchoolRole::withoutGlobalScopes()->where('school_id', $member->school_id)->find($member->school_role_id)
            : null;

        return array_values(array_intersect($role->permissions ?? [], self::all()));
    }

    public static function allows(?SchoolMember $member, string $permission): bool
    {
        return in_array($permission, self::forMember($member), true);
    }

    public static function route(?SchoolMember $member, string $route): bool
    {
        $permission = self::routeMap()[$route] ?? null;

        return $permission !== null && self::allows($member, $permission);
    }

    public static function routesFor(?SchoolMember $member): array
    {
        return array_keys(array_intersect(self::routeMap(), self::forMember($member)));
    }
}
