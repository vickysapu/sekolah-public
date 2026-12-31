<?php
namespace App\Services\Roles;

use App\Models\{SchoolMember, SchoolRole};
use App\Services\AuditLogger;
use App\Support\{Permissions, Tenant};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RoleService
{
    /** Hanya role pemilik yang otomatis ada. Role lain dibuat admin sekolah. */
    public function ensureSystemRoles(int $schoolId): void
    {
        Tenant::run($schoolId, fn () => SchoolRole::firstOrCreate(['key' => 'admin'], [
            'name' => 'Administrator', 'base_type' => 'staff', 'is_system' => true, 'permissions' => [],
        ]));
    }

    public function within(?SchoolMember $actor, array $permissions): bool
    {
        return array_diff($permissions, Permissions::forMember($actor)) === [];
    }

    /** Izin role yang sedang berlaku (yang dicabut dari sekolah diabaikan). */
    private function effective(SchoolRole $role): array
    {
        return array_values(array_intersect($role->permissions, Permissions::forSchool($role->school_id)));
    }

    public function canAssign(?SchoolMember $actor, SchoolRole $role): bool
    {
        return $actor !== null && $role->key !== 'admin' && $this->within($actor, $this->effective($role));
    }

    public function create(SchoolMember $actor, array $data): SchoolRole
    {
        $key = Str::limit(Str::slug($data['name']), 60, '');
        if ($key === '' || $key === 'admin' || SchoolRole::where('key', $key)->exists()) {
            throw ValidationException::withMessages(['name' => 'Nama role sudah dipakai atau tidak valid.']);
        }
        $role = SchoolRole::create(['key' => $key, 'name' => $data['name'], 'base_type' => $data['base_type'], 'permissions' => [], 'is_system' => false]);
        AuditLogger::record('role.created', $role);

        return $role;
    }

    public function update(SchoolMember $actor, SchoolRole $role, array $data): void
    {
        $this->assertEditable($actor, $role);
        $submitted = array_values(array_unique($data['permissions']));
        if (! $this->within($actor, $submitted)) {
            throw ValidationException::withMessages(['permissions' => 'Ada permission yang tidak boleh diberikan.']);
        }
        $before = $role->permissions;
        // yang sedang dicabut tetap disimpan, aktif lagi bila diberikan kembali
        $dormant = array_diff($before, Permissions::forSchool($role->school_id));
        $permissions = array_values(array_unique([...$submitted, ...$dormant]));
        $role->update(['name' => $data['name'], 'permissions' => $permissions]);
        AuditLogger::record('role.updated', $role, [
            'added' => array_values(array_diff($permissions, $before)),
            'removed' => array_values(array_diff($before, $permissions)),
        ]);
    }

    public function delete(SchoolMember $actor, SchoolRole $role): void
    {
        $this->assertEditable($actor, $role);
        if ($role->members()->exists()) {
            throw ValidationException::withMessages(['role' => 'Role masih dipakai anggota.']);
        }
        AuditLogger::record('role.deleted', $role, ['name' => $role->name]);
        $role->delete();
    }

    private function assertEditable(SchoolMember $actor, SchoolRole $role): void
    {
        $own = $actor->school_role_id === $role->id && $actor->role !== 'admin';
        abort_if($role->key === 'admin' || $own || ! $this->within($actor, $this->effective($role)), 403);
    }
}
