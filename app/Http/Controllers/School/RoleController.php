<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\SchoolRole;
use App\Services\Roles\RoleService;
use App\Support\Permissions;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class RoleController extends Controller
{
    public function __construct(private RoleService $roles)
    {
    }

    public function index(Request $request)
    {
        $new = $this->roles->syncPermissions();
        $this->roles->ensureSystemRoles(Tenant::id());
        $actor = $request->attributes->get('membership');

        $catalog = collect(Permissions::registry())->map(function ($name) {
            [$group, $action] = array_pad(explode('.', $name, 2), 2, 'view');

            return [
                'name' => $name,
                'group' => config("permissions.groups.$group", ucfirst($group)),
                'label' => config("permissions.actions.$action", ucfirst($action)),
                'sensitive' => in_array($name, config('permissions.sensitive'), true),
            ];
        });

        return Inertia::render('School/Roles/Index', [
            'catalog' => $catalog->values(),
            'newPermissions' => $new,
            'roles' => SchoolRole::withCount('members')->orderByDesc('is_system')->orderBy('name')->get()
                ->map(fn ($r) => [
                    'id' => $r->id, 'name' => $r->name, 'base_type' => $r->base_type,
                    'is_system' => $r->is_system, 'locked' => $r->key === 'admin',
                    'permissions' => $r->key === 'admin' ? Permissions::grantable('admin') : $r->permissions,
                    'grantable' => Permissions::grantable($r->base_type),
                    'members_count' => $r->members_count, // anggota lama tanpa school_role_id tidak terhitung
                ]),
            'mine' => $actor->role === 'admin' ? null : Permissions::forMember($actor),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'base_type' => ['required', Rule::in(SchoolRole::BASE_TYPES)],
        ]);
        $this->roles->create($request->attributes->get('membership'), $data);

        return back()->with('status', 'Role dibuat. Pilih permission lalu simpan.');
    }

    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'permissions' => ['present', 'array'],
            'permissions.*' => ['string'],
        ]);
        $this->roles->update($request->attributes->get('membership'), SchoolRole::findOrFail($id), $data);

        return back()->with('status', 'Role disimpan.');
    }

    public function destroy(Request $request, int $id)
    {
        $this->roles->delete($request->attributes->get('membership'), SchoolRole::findOrFail($id));

        return back()->with('status', 'Role dihapus.');
    }
}
