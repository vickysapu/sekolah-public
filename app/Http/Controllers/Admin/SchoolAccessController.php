<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Services\AuditLogger;
use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class SchoolAccessController extends Controller
{
    public function index(Request $request)
    {
        $school = $request->filled('school') ? School::findOrFail($request->integer('school')) : null;
        $counts = DB::table('school_permissions')->selectRaw('school_id, count(*) as total')
            ->groupBy('school_id')->pluck('total', 'school_id');

        return Inertia::render('Admin/SchoolAccess/Index', [
            'schools' => School::orderBy('name')->get(['id', 'name', 'status'])
                ->map(fn ($s) => ['id' => $s->id, 'name' => $s->name, 'status' => $s->status, 'total' => $counts[$s->id] ?? 0]),
            'permissions' => DB::table('permissions')->orderBy('group')->orderBy('name')->get()
                ->map(fn ($p) => ['name' => $p->name, 'group' => $p->group ?? 'Lainnya', 'label' => $p->label ?? $p->name]),
            'selected' => $school ? ['id' => $school->id, 'name' => $school->name, 'permissions' => Permissions::forSchool($school->id)] : null,
            'history' => $school ? DB::table('school_permission_logs as l')->leftJoin('users as u', 'u.id', '=', 'l.user_id')
                ->where('l.school_id', $school->id)->orderByDesc('l.id')->limit(100)
                ->get(['l.id', 'l.permission', 'l.action', 'l.created_at', 'u.name as actor']) : [],
        ]);
    }

    public function update(Request $request, School $school)
    {
        $data = $request->validate([
            'permissions' => ['present', 'array'],
            'permissions.*' => ['string', Rule::exists('permissions', 'name')],
        ]);
        $userId = $request->user()->id;

        DB::transaction(function () use ($data, $school, $userId) {
            School::whereKey($school->id)->lockForUpdate()->first();
            $before = Permissions::forSchool($school->id);
            $wanted = array_values(array_unique($data['permissions']));
            $ids = DB::table('permissions')->pluck('id', 'name');
            $added = array_values(array_diff($wanted, $before));
            $removed = array_values(array_diff($before, $wanted));

            DB::table('school_permissions')->where('school_id', $school->id)
                ->whereIn('permission_id', array_map(fn ($n) => $ids[$n], $removed))->delete();

            foreach ($added as $name) {
                DB::table('school_permissions')->insert(['school_id' => $school->id, 'permission_id' => $ids[$name],
                    'granted_by' => $userId, 'created_at' => now(), 'updated_at' => now()]);
            }
            foreach (['granted' => $added, 'revoked' => $removed] as $action => $names) {
                foreach ($names as $name) {
                    DB::table('school_permission_logs')->insert(['school_id' => $school->id, 'permission' => $name,
                        'action' => $action, 'user_id' => $userId, 'created_at' => now()]);
                }
            }
            AuditLogger::record('school.access_updated', $school, compact('added', 'removed'), $school->id);
        });

        return back()->with('status', 'Izin sekolah disimpan.');
    }
}
