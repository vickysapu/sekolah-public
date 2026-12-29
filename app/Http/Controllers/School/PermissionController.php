<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\SchoolRole;
use App\Services\AuditLogger;
use App\Services\Roles\RoleService;
use App\Support\Permissions;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class PermissionController extends Controller
{
    public function __construct(private RoleService $roles)
    {
    }

    public function index()
    {
        $stored = $this->systemRoles();

        $roles = collect(Permissions::EDITABLE_ROLES)->map(function ($key) use ($stored) {
            $assignable = Permissions::assignable($key);

            return [
                'key' => $key,
                'assignable' => $assignable,
                'defaults' => array_values(array_filter($assignable, fn ($p) => Permissions::roleHas($key, $p))),
                'enabled' => array_values(array_intersect($assignable, $stored[$key]->permissions)),
            ];
        });

        return Inertia::render('School/Permissions/Index', ['roles' => $roles]);
    }

    public function update(Request $request)
    {
        abort_unless($request->attributes->get('membership')->role === 'admin', 403);

        $rules = ['permissions' => ['required', 'array']];

        foreach (Permissions::EDITABLE_ROLES as $key) {
            $rules["permissions.$key"] = ['present', 'array'];
            $rules["permissions.$key.*"] = ['string', Rule::in(Permissions::assignable($key))];
        }

        $data = $request->validate($rules);
        $changes = [];

        foreach ($this->systemRoles() as $key => $role) {
            $kept = array_diff($role->permissions, Permissions::assignable($key));
            $next = array_values(array_unique([...$kept, ...$data['permissions'][$key]]));

            $changes[$key] = [
                'added' => array_values(array_diff($next, $role->permissions)),
                'removed' => array_values(array_diff($role->permissions, $next)),
            ];

            $role->update(['permissions' => $next]);
        }

        AuditLogger::record('school.permissions_updated', School::findOrFail(Tenant::id()), ['changes' => $changes]);

        return back()->with('status', 'Hak akses disimpan.');
    }

    private function systemRoles()
    {
        $this->roles->ensureSystemRoles(Tenant::id());

        return SchoolRole::whereIn('key', Permissions::EDITABLE_ROLES)->get()->keyBy('key');
    }
}