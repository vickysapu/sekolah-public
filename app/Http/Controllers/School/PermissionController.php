<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Services\AuditLogger;
use App\Support\Permissions;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class PermissionController extends Controller
{
    public function index()
    {
        $overrides = School::findOrFail(Tenant::id())->settings['role_permissions'] ?? [];

        $roles = collect(Permissions::EDITABLE_ROLES)->map(function ($role) use ($overrides) {
            $assignable = Permissions::assignable($role);
            $defaults = array_values(array_filter($assignable, fn ($p) => Permissions::roleHas($role, $p)));

            return [
                'key' => $role,
                'assignable' => $assignable,
                'defaults' => $defaults,
                'enabled' => array_values(array_filter($assignable, fn ($p) => $overrides[$role][$p] ?? Permissions::roleHas($role, $p))),
            ];
        });

        return Inertia::render('School/Permissions/Index', ['roles' => $roles]);
    }

    public function update(Request $request)
    {
        $rules = ['permissions' => ['required', 'array']];

        foreach (Permissions::EDITABLE_ROLES as $role) {
            $rules["permissions.$role"] = ['present', 'array'];
            $rules["permissions.$role.*"] = ['string', Rule::in(Permissions::assignable($role))];
        }

        $data = $request->validate($rules);

        $school = School::findOrFail(Tenant::id());
        $overrides = [];

        foreach (Permissions::EDITABLE_ROLES as $role) {
            foreach (Permissions::assignable($role) as $permission) {
                $enabled = in_array($permission, $data['permissions'][$role], true);

                if ($enabled !== Permissions::roleHas($role, $permission)) {
                    $overrides[$role][$permission] = $enabled;
                }
            }
        }

        $settings = $school->settings ?? [];
        $settings['role_permissions'] = $overrides;
        $school->settings = $settings;
        $school->save();

        AuditLogger::record('school.permissions_updated', $school, ['changes' => $overrides]);

        return back()->with('status', 'Hak akses disimpan.');
    }
}
