<?php
namespace App\Support;

use App\Models\{SchoolMember, SchoolRole};
use Illuminate\Support\Facades\DB;

/** Permission dibaca dari database, dibatasi oleh izin yang diberikan Administrator Pusat ke sekolah. */
class Permissions
{
    public static function all(): array
    {
        return DB::table('permissions')->orderBy('group')->orderBy('name')->pluck('name')->all();
    }

    public static function registry(): array { return self::all(); }

    /** Izin sekolah. Tidak di-cache, supaya pencabutan langsung berlaku. */
    public static function forSchool(int $schoolId): array
    {
        return DB::table('school_permissions as s')->join('permissions as p', 'p.id', '=', 's.permission_id')
            ->where('s.school_id', $schoolId)->orderBy('p.name')->pluck('p.name')->all();
    }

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
        $granted = self::forSchool($member->school_id);

        // Admin sekolah hanya mendapat apa yang diberikan ke sekolahnya.
        if ($member->role === 'admin') {
            return $granted;
        }
        $role = $member->school_role_id
            ? SchoolRole::withoutGlobalScopes()->where('school_id', $member->school_id)->find($member->school_role_id)
            : null;

        return array_values(array_intersect($role->permissions ?? [], $granted));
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
