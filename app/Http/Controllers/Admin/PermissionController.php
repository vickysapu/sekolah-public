<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Route};
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class PermissionController extends Controller
{
    private function routeNames(): array
    {
        return collect(Route::getRoutes())->filter(fn ($r) => in_array('permission', $r->gatherMiddleware(), true))
            ->map(fn ($r) => $r->getName())->filter()->values()->all();
    }

    public function index()
    {
        $map = Permissions::routeMap();

        return Inertia::render('Admin/Permissions/Index', [
            'permissions' => DB::table('permissions')->orderBy('group')->orderBy('name')->get()
                ->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'group' => $p->group, 'label' => $p->label,
                    'locked' => (bool) $p->is_locked, 'routes' => array_keys($map, $p->name, true)]),
            'routes' => $this->routeNames(),
        ]);
    }

    public function save(Request $request, ?int $id = null)
    {
        $data = $request->validate([
            'name' => ['required', 'regex:/^[a-z]+(\.[a-z_]+)+$/', 'max:80', Rule::unique('permissions')->ignore($id)],
            'group' => ['required', 'string', 'max:60'],
            'label' => ['required', 'string', 'max:100'],
            'routes' => ['present', 'array'],
            'routes.*' => [Rule::in($this->routeNames())],
        ]);

        DB::transaction(function () use ($data, $id) {
            $old = $id ? DB::table('permissions')->where('id', $id)->first() : null;
            abort_if($id && ! $old, 404);
            $row = ['name' => $data['name'], 'group' => $data['group'], 'label' => $data['label'], 'updated_at' => now()];
            $routes = $data['routes'];
            if ($old?->is_locked) {
                $row['name'] = $old->name;
                $routes = array_keys(Permissions::routeMap(), $old->name, true);
            }
            if ($old) {
                DB::table('permissions')->where('id', $id)->update($row);
                // nama berubah: ikut ganti di semua role
                if ($old->name !== $row['name']) {
                    foreach (DB::table('school_roles')->get(['id', 'permissions']) as $role) {
                        $list = array_map(fn ($n) => $n === $old->name ? $row['name'] : $n, json_decode($role->permissions, true) ?? []);
                        DB::table('school_roles')->where('id', $role->id)->update(['permissions' => json_encode($list)]);
                    }
                }
            } else {
                $id = DB::table('permissions')->insertGetId($row + ['created_at' => now()]);
            }
            $locked = DB::table('permission_routes')->whereIn('permission_id', DB::table('permissions')->where('is_locked', true)->where('id', '!=', $id)->pluck('id'))->pluck('route_name')->all();
            $routes = array_diff($routes, $locked);
            DB::table('permission_routes')->where('permission_id', $id)->orWhereIn('route_name', $routes)->delete();
            DB::table('permission_routes')->insert(array_map(fn ($r) => ['permission_id' => $id, 'route_name' => $r], array_values($routes)));
        });
        AuditLogger::record('permission.saved', null, ['name' => $data['name']]);

        return back()->with('status', 'Permission disimpan.');
    }

    public function destroy(int $id)
    {
        abort_unless(DB::table('permissions')->where('id', $id)->where('is_locked', false)->delete(), 403);
        AuditLogger::record('permission.deleted', null, ['id' => $id]);

        return back()->with('status', 'Permission dihapus.');
    }
}
