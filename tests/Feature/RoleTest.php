<?php

use App\Models\School;
use App\Models\SchoolRole;
use App\Models\User;
use App\Services\Roles\RoleService;
use App\Support\Permissions;
use Illuminate\Support\Facades\Notification;

beforeEach(fn () => Notification::fake());

function sekolahRole(): array
{
    $school = School::factory()->active()->create();
    $admin = User::factory()->create();
    $school->members()->create(['user_id' => $admin->id, 'role' => 'admin']);

    return [$school, $admin];
}

function buatRole(School $school, User $admin, string $name, array $permissions): SchoolRole
{
    test()->actingAs($admin)->post(route('school.roles.store'), ['name' => $name, 'base_type' => 'staff'])->assertSessionHasNoErrors();
    $role = SchoolRole::withoutGlobalScopes()->where('school_id', $school->id)->where('name', $name)->firstOrFail();
    test()->actingAs($admin)->put(route('school.roles.update', $role->id), compact('name', 'permissions'))->assertSessionHasNoErrors();

    return $role->fresh();
}

function akunRole(User $actor, string $role, string $email)
{
    return test()->actingAs($actor)->post(route('school.accounts.store'), ['name' => 'Uji Coba', 'email' => $email, 'role' => $role]);
}

it('role baru bisa dibuat, diberi permission, dan dipakai akun baru', function () {
    [$school, $admin] = sekolahRole();
    buatRole($school, $admin, 'Kepala Sekolah', ['audit.view']);

    akunRole($admin, 'kepala-sekolah', 'kepsek@contoh.id')->assertSessionHasNoErrors();
    $member = $school->members()->where('role', 'staff')->firstOrFail();

    expect(Permissions::allows($member, 'audit.view'))->toBeTrue()
        ->and(Permissions::allows($member, 'school.settings'))->toBeFalse();
});

it('pemegang delegasi tidak bisa menaikkan hak aksesnya', function () {
    [$school, $admin] = sekolahRole();
    $tu = buatRole($school, $admin, 'Tata Usaha', ['accounts.view', 'accounts.manage', 'roles.manage']);
    buatRole($school, $admin, 'Kurikulum', ['grades.correct']);
    akunRole($admin, 'tata-usaha', 'tu@contoh.id');
    $user = User::firstWhere('email', 'tu@contoh.id');
    $user->forceFill(['status' => 'active'])->save();
    $this->flushSession();

    akunRole($user, 'kurikulum', 'x@contoh.id')->assertSessionHasErrors('role');
    $this->actingAs($user)->put(route('school.roles.update', $tu->id), [
        'name' => 'Tata Usaha', 'permissions' => ['school.settings'],
    ])->assertForbidden();
});

it('murid dan orang tua tidak bisa diberi permission di luar batas tipenya', function () {
    [$school, $admin] = sekolahRole();
    $this->actingAs($admin)->get(route('school.roles.index'))->assertOk();
    $parent = SchoolRole::withoutGlobalScopes()->where('school_id', $school->id)->where('key', 'parent')->firstOrFail();

    $this->actingAs($admin)->put(route('school.roles.update', $parent->id), [
        'name' => 'Orang tua', 'permissions' => ['grades.view'],
    ])->assertSessionHasErrors('permissions');
});

it('role sekolah lain tidak bisa diubah, dan sinkronisasi tidak memberi akses', function () {
    [$a, $adminA] = sekolahRole();
    [$b, $adminB] = sekolahRole();
    $milikB = buatRole($b, $adminB, 'Wakil', []);
    $this->flushSession();

    $this->actingAs($adminA)->put(route('school.roles.update', $milikB->id), ['name' => 'X', 'permissions' => []])->assertNotFound();
    app(RoleService::class)->syncPermissions();
    expect(app(RoleService::class)->syncPermissions())->toBe([])
        ->and($milikB->fresh()->permissions)->toBe([]);
});
