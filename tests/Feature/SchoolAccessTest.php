<?php

use App\Models\{School, SchoolRole, User};
use App\Support\{Permissions, Tenant};
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\{DB, Route};

beforeEach(function () {
    $this->withoutVite();
    $this->seed(PermissionSeeder::class);
});

function aksesSekolah(): array
{
    $school = School::factory()->active()->create();
    $admin = User::factory()->create();
    $member = $school->members()->create(['user_id' => $admin->id, 'role' => 'admin']);

    return [$school, $admin, $member];
}

function aksesPusat(School $school, array $names)
{
    test()->flushSession();
    $pusat = User::factory()->create(['is_super_admin' => true]);

    return test()->actingAs($pusat)->put(route('admin.school-access.update', $school), ['permissions' => $names]);
}

function aksesMasuk(User $user)
{
    test()->flushSession();

    return test()->actingAs($user);
}

it('sekolah baru kosong dan admin sekolah tidak otomatis punya akses', function () {
    [$school, $admin, $member] = aksesSekolah();

    expect(Permissions::forSchool($school->id))->toBe([])->and(Permissions::forMember($member))->toBe([]);
    aksesMasuk($admin)->get(route('school.accounts.index'))->assertForbidden();
    aksesMasuk($admin)->get(route('school.roles.index'))->assertForbidden();
});

it('pusat memberi dan mencabut izin, berlaku langsung dan tercatat', function () {
    [$school, $admin] = aksesSekolah();

    aksesPusat($school, ['audit.view'])->assertSessionHasNoErrors();
    aksesMasuk($admin)->get(route('school.audit.index'))->assertOk();
    aksesMasuk($admin)->get(route('school.accounts.index'))->assertForbidden();

    aksesPusat($school, [])->assertSessionHasNoErrors();
    aksesMasuk($admin)->get(route('school.audit.index'))->assertForbidden();
    expect(DB::table('school_permission_logs')->pluck('action')->all())->toBe(['granted', 'revoked']);
});

it('izin sekolah A tidak berlaku di sekolah B', function () {
    [$a] = aksesSekolah();
    [, $adminB] = aksesSekolah();
    aksesPusat($a, ['audit.view']);

    aksesMasuk($adminB)->get(route('school.audit.index'))->assertForbidden();
    aksesMasuk($adminB)->withSession(['school_id' => $a->id])->get(route('school.audit.index'))->assertForbidden();
});

it('admin sekolah tidak bisa membuka pengaturan platform atau memberi izin ke sekolahnya', function () {
    [$school, $admin] = aksesSekolah();

    aksesMasuk($admin)->get(route('admin.school-access.index'))->assertForbidden();
    aksesMasuk($admin)->put(route('admin.school-access.update', $school), ['permissions' => ['audit.view']])->assertForbidden();
    aksesMasuk($admin)->post(route('admin.permissions.store'), [])->assertForbidden();
    expect(Permissions::forSchool($school->id))->toBe([]);
});

it('role internal tidak bisa melebihi izin sekolah, dan pencabutan membatasi role', function () {
    [$school, $admin] = aksesSekolah();
    aksesPusat($school, ['roles.manage', 'audit.view']);
    aksesMasuk($admin)->post(route('school.roles.store'), ['name' => 'Tata Usaha', 'base_type' => 'staff']);
    $role = SchoolRole::withoutGlobalScopes()->where('school_id', $school->id)->where('key', 'tata-usaha')->firstOrFail();

    aksesMasuk($admin)->put(route('school.roles.update', $role->id), ['name' => 'Tata Usaha', 'permissions' => ['accounts.manage']])
        ->assertSessionHasErrors('permissions');
    aksesMasuk($admin)->put(route('school.roles.update', $role->id), ['name' => 'Tata Usaha', 'permissions' => ['audit.view']])
        ->assertSessionHasNoErrors();

    $staf = $school->members()->create(['user_id' => User::factory()->create()->id, 'role' => 'staff', 'school_role_id' => $role->id]);
    expect(Permissions::forMember($staf))->toBe(['audit.view']);

    aksesPusat($school, ['roles.manage']);
    expect(Permissions::forMember($staf))->toBe([]);
    aksesPusat($school, ['roles.manage', 'audit.view']);
    expect(Permissions::forMember($staf))->toBe(['audit.view']);
});

it('seeder aman dijalankan berulang', function () {
    $hitung = fn () => [DB::table('permissions')->count(), DB::table('permission_routes')->count()];
    $awal = $hitung();
    $this->seed(PermissionSeeder::class);

    expect($hitung())->toBe($awal)->and(DB::table('school_permissions')->count())->toBe(0);
});

it('setiap route sekolah dijaga permission yang terdaftar', function () {
    $map = Permissions::routeMap();
    $bocor = [];
    foreach (Route::getRoutes() as $route) {
        $name = $route->getName();
        $mw = $route->gatherMiddleware();
        if (! $name || ! str_starts_with($name, 'school.') || ! in_array('school', $mw, true) || $name === 'school.settings.logo') {
            continue;
        }
        if (! in_array('permission', $mw, true) || ! isset($map[$name])) {
            $bocor[] = $name;
        }
    }

    expect($bocor)->toBe([]);
});

it('permission yang tidak terpetakan ditolak', function () {
    [$school, $admin] = aksesSekolah();
    aksesPusat($school, ['audit.view']);
    DB::table('permission_routes')->where('route_name', 'school.audit.index')->delete();

    aksesMasuk($admin)->get(route('school.audit.index'))->assertForbidden();
});

it('API ditolak tanpa izin sekolah walau scope token benar', function () {
    [$school] = aksesSekolah();
    Tenant::run($school->id, fn () => \App\Models\SchoolApiKey::create(['name' => 'x', 'key_hash' => hash('sha256', 'rahasia'), 'scopes' => ['academic.read']]));

    $this->withToken('rahasia')->getJson('/api/v1/classrooms')->assertForbidden();
    aksesPusat($school, ['api.classrooms']);
    $this->withToken('rahasia')->getJson('/api/v1/classrooms')->assertOk();
});
