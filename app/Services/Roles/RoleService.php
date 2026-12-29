<?php

namespace App\Services\Roles;

use App\Models\SchoolMember;
use App\Models\SchoolRole;
use App\Services\AuditLogger;
use App\Support\Permissions;
use App\Support\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RoleService
{
    private const SYSTEM = ['admin' => 'Administrator', 'teacher' => 'Guru', 'student' => 'Murid', 'parent' => 'Orang tua'];

    /** Mencatat permission baru. Tidak pernah memberikannya ke role mana pun. */
    public function syncPermissions(): array
    {
        $new = array_values(array_diff(Permissions::registry(), DB::table('permissions')->pluck('name')->all()));

        if ($new) {
            DB::table('permissions')->insertOrIgnore(array_map(
                fn ($name) => ['name' => $name, 'created_at' => now(), 'updated_at' => now()], $new
            ));
        }

        return $new;
    }

    public function ensureSystemRoles(int $schoolId): void
    {
        Tenant::run($schoolId, function () {
            foreach (self::SYSTEM as $key => $name) {
                SchoolRole::firstOrCreate(['key' => $key], [
                    'name' => $name, 'base_type' => $key, 'is_system' => true,
                    'permissions' => config("permissions.roles.$key"),
                ]);
            }
        });
    }

    /** Cegah eskalasi: pelaku hanya boleh memberi permission yang ia miliki sendiri. */
    public function within(?SchoolMember $actor, array $permissions): bool
    {
        $extra = array_diff($permissions, Permissions::forMember($actor), config('permissions.self_service'));

        return $actor?->role === 'admin' || $extra === [];
    }

    public function canAssign(?SchoolMember $actor, SchoolRole $role): bool
    {
        // Murid dan orang tua hanya melihat data sendiri, jadi boleh diberikan oleh petugas akun.
        return $role->key !== 'admin'
            && (in_array($role->base_type, ['student', 'parent'], true) || $this->within($actor, $role->permissions));
    }

    public function create(SchoolMember $actor, array $data): SchoolRole
    {
        $key = Str::limit(Str::slug($data['name']), 60, '');

        if ($key === '' || in_array($key, [...array_keys(self::SYSTEM), 'staff'], true) || SchoolRole::where('key', $key)->exists()) {
            throw ValidationException::withMessages(['name' => 'Nama role sudah dipakai atau tidak valid.']);
        }

        $role = SchoolRole::create([
            'key' => $key, 'name' => $data['name'], 'base_type' => $data['base_type'],
            'permissions' => [], 'is_system' => false,
        ]);
        AuditLogger::record('role.created', $role, ['base_type' => $role->base_type]);

        return $role;
    }

    public function update(SchoolMember $actor, SchoolRole $role, array $data): void
    {
        $this->assertEditable($actor, $role);
        $permissions = array_values(array_unique($data['permissions']));

        if (array_diff($permissions, Permissions::grantable($role->base_type)) || ! $this->within($actor, $permissions)) {
            throw ValidationException::withMessages(['permissions' => 'Ada permission yang tidak boleh diberikan ke role ini.']);
        }

        $before = $role->permissions;
        $role->update(['name' => $data['name'], 'permissions' => $permissions]);

        AuditLogger::record('role.updated', $role, [
            'added' => array_values(array_diff($permissions, $before)),
            'removed' => array_values(array_diff($before, $permissions)),
        ]);
    }

    public function delete(SchoolMember $actor, SchoolRole $role): void
    {
        $this->assertEditable($actor, $role);

        if ($role->is_system || $role->members()->exists()) {
            throw ValidationException::withMessages(['role' => 'Role bawaan atau role yang masih dipakai tidak bisa dihapus.']);
        }

        AuditLogger::record('role.deleted', $role, ['name' => $role->name]);
        $role->delete();
    }

    private function assertEditable(SchoolMember $actor, SchoolRole $role): void
    {
        $own = $actor->school_role_id === $role->id && $actor->role !== 'admin';
        abort_if($role->key === 'admin' || $own || ! $this->within($actor, $role->permissions), 403);
    }
}
