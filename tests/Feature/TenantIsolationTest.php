<?php

use App\Models\Concerns\BelongsToSchool;
use App\Models\School;
use App\Models\SchoolMember;
use App\Models\User;
use App\Support\Tenant;
use Illuminate\Support\Facades\Route;

class TenantProbe extends SchoolMember
{
    use BelongsToSchool;

    protected $table = 'school_members';
}

function probe(School $school, string $role = 'student'): TenantProbe
{
    return Tenant::run($school->id, fn () => TenantProbe::create([
        'user_id' => User::factory()->create()->id,
        'role' => $role,
    ]));
}

afterEach(fn () => Tenant::forget());

it('hanya menampilkan data milik sekolah aktif', function () {
    $a = School::factory()->active()->create();
    $b = School::factory()->active()->create();
    probe($a);
    probe($a);
    probe($b);

    expect(Tenant::run($a->id, fn () => TenantProbe::count()))->toBe(2);
    expect(Tenant::run($b->id, fn () => TenantProbe::count()))->toBe(1);
});

it('tidak bisa mengambil data sekolah lain lewat ID (IDOR)', function () {
    $a = School::factory()->active()->create();
    $b = School::factory()->active()->create();
    $punyaB = probe($b);

    $hasil = Tenant::run($a->id, fn () => TenantProbe::find($punyaB->id));

    expect($hasil)->toBeNull();
});

it('tidak bisa mengubah atau menghapus data sekolah lain', function () {
    $a = School::factory()->active()->create();
    $b = School::factory()->active()->create();
    $punyaB = probe($b);

    $diubah = Tenant::run($a->id, fn () => TenantProbe::where('id', $punyaB->id)->update(['status' => 'hacked']));
    $dihapus = Tenant::run($a->id, fn () => TenantProbe::where('id', $punyaB->id)->delete());

    expect($diubah)->toBe(0)->and($dihapus)->toBe(0);
    expect(SchoolMember::find($punyaB->id)->status)->toBe('active');
});

it('tanpa konteks sekolah tidak mengembalikan data apa pun', function () {
    probe(School::factory()->active()->create());

    expect(TenantProbe::count())->toBe(0);
});

it('menolak pembuatan data tanpa konteks sekolah', function () {
    TenantProbe::create(['user_id' => User::factory()->create()->id, 'role' => 'student']);
})->throws(RuntimeException::class);

it('memaksa school_id sesuai konteks walau dikirim school_id lain', function () {
    $a = School::factory()->active()->create();
    $b = School::factory()->active()->create();

    $data = Tenant::run($a->id, fn () => TenantProbe::forceCreate([
        'school_id' => $b->id,
        'user_id' => User::factory()->create()->id,
        'role' => 'student',
    ]));

    expect($data->school_id)->toBe($a->id);
});

it('satu akun dapat bergabung di dua sekolah tanpa mencampur data', function () {
    $user = User::factory()->create();
    $a = School::factory()->active()->create();
    $b = School::factory()->active()->create();
    $a->members()->create(['user_id' => $user->id, 'role' => 'teacher']);
    $b->members()->create(['user_id' => $user->id, 'role' => 'parent']);

    expect($user->memberships)->toHaveCount(2);
    expect(Tenant::run($a->id, fn () => TenantProbe::pluck('role')->all()))->toBe(['teacher']);
    expect(Tenant::run($b->id, fn () => TenantProbe::pluck('role')->all()))->toBe(['parent']);
});

it('middleware school mengatur konteks dan menolak non-anggota', function () {
    Route::middleware(['web', 'auth', 'school'])->get('/_probe', fn () => response((string) Tenant::id()));

    $a = School::factory()->active()->create();
    $b = School::factory()->active()->create();
    $anggota = User::factory()->create();
    $orangLuar = User::factory()->create();
    $a->members()->create(['user_id' => $anggota->id, 'role' => 'teacher']);

    $this->actingAs($anggota)->get('/_probe')->assertOk()->assertSee((string) $a->id);

    // session dimanipulasi ke sekolah lain: tetap ditolak
    $this->actingAs($anggota)->withSession(['school_id' => $b->id])->get('/_probe')->assertForbidden();

    $this->actingAs($orangLuar)->get('/_probe')->assertForbidden();
});

it('menolak akses ke sekolah yang belum aktif', function () {
    Route::middleware(['web', 'auth', 'school'])->get('/_probe2', fn () => response('ok'));

    $sekolah = School::factory()->create(); // status draft
    $user = User::factory()->create();
    $sekolah->members()->create(['user_id' => $user->id, 'role' => 'admin']);

    $this->actingAs($user)->get('/_probe2')->assertForbidden();
});
it('menolak pengguna yang disuspend walau anggota sekolah aktif', function () {
    Route::middleware(['web', 'auth', 'school'])->get('/_probe3', fn () => response('ok'));

    $sekolah = School::factory()->active()->create();
    $user = User::factory()->create(['status' => 'suspended']);
    $sekolah->members()->create(['user_id' => $user->id, 'role' => 'teacher']);

    $this->actingAs($user)->get('/_probe3')->assertForbidden();
});