<?php

use App\Models\AuditLog;
use App\Models\School;
use App\Models\User;
use App\Services\Schools\SchoolReviewService;
use App\Support\Permissions;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;

beforeEach(fn () => Notification::fake());

function sekolahAudit(string $role = 'admin'): array
{
    $school = School::factory()->active()->create();
    $user = User::factory()->create();
    $school->members()->create(['user_id' => $user->id, 'role' => $role]);

    return [$school, $user];
}

it('matriks permission valid dan role non-admin tidak punya akses sensitif', function () {
    $roles = config('permissions.roles');

    expect(array_keys($roles))->toEqualCanonicalizing(['admin', 'teacher', 'student', 'parent']);
    foreach (config('permissions.sensitive') as $p) {
        expect(Permissions::roleHas('admin', $p))->toBeTrue();
        foreach (['teacher', 'student', 'parent'] as $r) {
            expect(Permissions::roleHas($r, $p))->toBeFalse();
        }
    }
});

it('guru, murid, dan orang tua ditolak di semua halaman admin sekolah', function () {
    foreach (['teacher', 'student', 'parent'] as $role) {
        [, $u] = sekolahAudit($role);
        foreach (['school.accounts.index', 'school.accounts.import', 'school.audit.index'] as $name) {
            $this->actingAs($u)->get(route($name))->assertForbidden();
        }
    }
});

it('semua route /sekolah dan /admin wajib login', function () {
    foreach (Route::getRoutes() as $route) {
        if (str_starts_with($route->uri(), 'sekolah') || str_starts_with($route->uri(), 'admin')) {
            expect($route->gatherMiddleware())->toContain('auth');
        }
    }
});

it('pembuatan akun, perubahan status, dan keputusan sekolah tercatat di audit log', function () {
    [$school, $admin] = sekolahAudit();

    $this->actingAs($admin)->post(route('school.accounts.store'), [
        'name' => 'Bu Ani', 'email' => 'ani@contoh.id', 'role' => 'teacher',
    ]);
    $member = $school->members()->where('role', 'teacher')->first();
    $this->actingAs($admin)->patch(route('school.accounts.status', $member->id), ['status' => 'suspended']);

    expect(AuditLog::where('school_id', $school->id)->pluck('action')->all())
        ->toContain('account.created', 'account.status_changed');

    $review = School::factory()->create(['status' => 'submitted']);
    $sa = User::factory()->create(['is_super_admin' => true]);
    app(SchoolReviewService::class)->transition($review, 'review', null, $sa);

    $log = AuditLog::where('action', 'school.review')->first();
    expect($log->school_id)->toBe($review->id)->and($log->meta['to'])->toBe('under_review');
});

it('log audit hanya menampilkan data sekolah sendiri', function () {
        $this->withoutExceptionHandling();   // tambahkan sementara

    [$a, $adminA] = sekolahAudit();
    [$b] = sekolahAudit();
    AuditLog::create(['school_id' => $a->id, 'action' => 'milik.a', 'created_at' => now()]);
    AuditLog::create(['school_id' => $b->id, 'action' => 'milik.b', 'created_at' => now()]);

    $this->actingAs($adminA)->get(route('school.audit.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->has('logs.data', 1)->where('logs.data.0.action', 'milik.a'));
});

it('admin sekolah tidak bisa menjadi super admin lewat request', function () {
    [$school, $admin] = sekolahAudit();

    $this->actingAs($admin)->post(route('school.accounts.store'), [
        'name' => 'X', 'email' => 'x@contoh.id', 'role' => 'teacher', 'is_super_admin' => true, 'status' => 'active',
    ]);
    $this->actingAs($admin)->patch('/profile', [
        'name' => 'Admin', 'email' => $admin->email, 'is_super_admin' => true,
    ]);

    expect((bool) User::firstWhere('email', 'x@contoh.id')->is_super_admin)->toBeFalse();
    expect((bool) $admin->fresh()->is_super_admin)->toBeFalse();
    $this->actingAs($admin)->get(route('admin.schools.index'))->assertForbidden();
});

it('Super Admin tidak otomatis punya akses ke halaman sekolah', function () {
    $sa = User::factory()->create(['is_super_admin' => true]);

    $this->actingAs($sa)->get(route('school.accounts.index'))->assertForbidden();
});