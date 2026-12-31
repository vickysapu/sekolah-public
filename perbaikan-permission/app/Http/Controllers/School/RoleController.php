<?php
namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\SchoolRole;
use App\Services\Roles\RoleService;
use App\Support\{Permissions, Tenant};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class RoleController extends Controller
{
    public function __construct(private RoleService $roles) {}

    public function index(Request $request)
    {
        $this->roles->ensureSystemRoles(Tenant::id());
        $actor = $request->attributes->get('membership');
        $granted = Permissions::forSchool(Tenant::id());

        return Inertia::render('School/Roles/Index', [
            'catalog' => DB::table('permissions')->whereIn('name', $granted)->orderBy('group')->get()
                ->map(fn ($p) => ['name' => $p->name, 'group' => $p->group, 'label' => $p->label ?? $p->name]),
            'roles' => SchoolRole::orderByDesc('is_system')->orderBy('name')->get()->map(fn ($r) => [
                'id' => $r->id, 'name' => $r->name, 'base_type' => $r->base_type, 'is_system' => $r->is_system,
                'locked' => $r->key === 'admin',
                'permissions' => $r->key === 'admin' ? $granted : array_values(array_intersect($r->permissions, $granted)),
            ]),
            'mine' => $actor->role === 'admin' ? null : Permissions::forMember($actor),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:80'], 'base_type' => ['required', Rule::in(SchoolRole::BASE_TYPES)]]);
        $this->roles->create($request->attributes->get('membership'), $data);

        return back()->with('status', 'Role dibuat. Pilih permission lalu simpan.');
    }

    public function update(Request $request, int $id)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:80'], 'permissions' => ['present', 'array'], 'permissions.*' => ['string']]);
        $this->roles->update($request->attributes->get('membership'), SchoolRole::findOrFail($id), $data);

        return back()->with('status', 'Role disimpan.');
    }

    public function destroy(Request $request, int $id)
    {
        $this->roles->delete($request->attributes->get('membership'), SchoolRole::findOrFail($id));

        return back()->with('status', 'Role dihapus.');
    }
}
