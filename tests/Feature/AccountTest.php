<?php

use App\Models\School;
use App\Models\SchoolMember;
use App\Models\User;
use App\Notifications\AccountInvitation;
use App\Services\Accounts\AccountService;
use Illuminate\Support\Facades\Notification;

function sekolahDenganAdmin(): array
{
    $school = School::factory()->active()->create();
    $admin = User::factory()->create();
    $school->members()->create(['user_id' => $admin->id, 'role' => 'admin']);

    return [$school, $admin];
}

function undang(School $school, string $email = 'ani@contoh.id', string $role = 'teacher'): User
{
    app(AccountService::class)->create($school, ['name' => 'Bu Ani', 'email' => $email], $role);

    return User::firstWhere('email', $email);
}

function tokenDari(User $u): string
{
    $token = null;
    Notification::assertSentTo($u, AccountInvitation::class, function ($n) use (&$token) {
        $token = $n->token;

        return true;
    });

    return $token;
}

function aktivasi(User $u, ?string $token, string $pw = 'Rahasia#2026x')
{
    return test()->post(route('activation.store'), [
        'token' => $token ?? 'salah', 'email' => $u->email,
        'password' => $pw, 'password_confirmation' => $pw,
    ]);
}

beforeEach(fn () => Notification::fake());

it('admin membuat akun guru: status invited, undangan terkirim', function () {
    [$school, $admin] = sekolahDenganAdmin();

    $this->actingAs($admin)->post(route('school.accounts.store'), [
        'name' => 'Bu Ani', 'email' => 'ani@contoh.id', 'role' => 'teacher',
    ])->assertSessionHasNoErrors();

    $u = User::firstWhere('email', 'ani@contoh.id');
    expect($u->status)->toBe('invited')->and($u->username)->toBe('bu.ani');
    expect(SchoolMember::where('school_id', $school->id)->where('user_id', $u->id)->value('role'))->toBe('teacher');
    Notification::assertSentTo($u, AccountInvitation::class);
});

it('murid wajib NIS, dan NIS unik hanya di dalam satu sekolah', function () {
    [$a, $adminA] = sekolahDenganAdmin();
    [$b, $adminB] = sekolahDenganAdmin();
    $data = ['name' => 'Dina', 'email' => 'dina@contoh.id', 'role' => 'student'];

    $this->actingAs($adminA)->post(route('school.accounts.store'), $data)->assertSessionHasErrors('nis');
    $this->actingAs($adminA)->post(route('school.accounts.store'), $data + ['nis' => '555'])->assertSessionHasNoErrors();
    $this->actingAs($adminA)->post(route('school.accounts.store'), ['email' => 'eko@contoh.id', 'name' => 'Eko', 'role' => 'student', 'nis' => '555'])
        ->assertSessionHasErrors('nis');
    $this->actingAs($adminB)->post(route('school.accounts.store'), ['email' => 'eko@contoh.id', 'name' => 'Eko', 'role' => 'student', 'nis' => '555'])
        ->assertSessionHasNoErrors();
});

it('role admin tidak bisa dibuat lewat form', function () {
    [, $admin] = sekolahDenganAdmin();

    $this->actingAs($admin)->post(route('school.accounts.store'), [
        'name' => 'X', 'email' => 'x@contoh.id', 'role' => 'admin',
    ])->assertSessionHasErrors('role');
    expect(User::where('email', 'x@contoh.id')->exists())->toBeFalse();
});

it('email lama hanya ditambah keanggotaan, tanpa akun baru atau undangan', function () {
    [$school, $admin] = sekolahDenganAdmin();
    $lama = User::factory()->create(['email' => 'multi@contoh.id']);

    $this->actingAs($admin)->post(route('school.accounts.store'), [
        'name' => 'Nama Lain', 'email' => 'multi@contoh.id', 'role' => 'parent',
    ])->assertSessionHasNoErrors();

    expect(User::where('email', 'multi@contoh.id')->count())->toBe(1);
    expect($lama->fresh()->name)->not->toBe('Nama Lain');
    expect($lama->memberships()->where('school_id', $school->id)->count())->toBe(1);
    Notification::assertNothingSent();
});

it('menolak akun ganda dengan role yang sama', function () {
    [$school, $admin] = sekolahDenganAdmin();
    undang($school);

    $this->actingAs($admin)->post(route('school.accounts.store'), [
        'name' => 'Bu Ani', 'email' => 'ani@contoh.id', 'role' => 'teacher',
    ])->assertSessionHasErrors('email');
});

it('hanya admin sekolah yang boleh mengelola akun', function () {
    [$school] = sekolahDenganAdmin();
    $guru = User::factory()->create();
    $school->members()->create(['user_id' => $guru->id, 'role' => 'teacher']);

    $this->actingAs($guru)->get(route('school.accounts.index'))->assertForbidden();
    $this->actingAs($guru)->post(route('school.accounts.store'), [
        'name' => 'X', 'email' => 'x@contoh.id', 'role' => 'teacher',
    ])->assertForbidden();
});

it('admin sekolah A tidak bisa mengubah anggota sekolah B', function () {
    [, $adminA] = sekolahDenganAdmin();
    [$b] = sekolahDenganAdmin();
    undang($b);
    $milikB = SchoolMember::where('school_id', $b->id)->where('role', 'teacher')->first();

    $this->actingAs($adminA)->patch(route('school.accounts.status', $milikB->id), ['status' => 'suspended'])->assertNotFound();
    expect($milikB->fresh()->status)->toBe('active');
});

it('admin tidak bisa menangguhkan akunnya sendiri', function () {
    [$school, $admin] = sekolahDenganAdmin();
    $self = SchoolMember::where('school_id', $school->id)->where('user_id', $admin->id)->first();

    $this->actingAs($admin)->patch(route('school.accounts.status', $self->id), ['status' => 'suspended'])
        ->assertSessionHasErrors('status');
    expect($self->fresh()->status)->toBe('active');
});

it('anggota yang ditangguhkan kehilangan akses sekolah', function () {
    [$school, $admin] = sekolahDenganAdmin();
    $u = User::factory()->create();
    $m = $school->members()->create(['user_id' => $u->id, 'role' => 'admin']);

    $this->actingAs($u)->get(route('school.accounts.index'))->assertOk();
    $m->update(['status' => 'suspended']);
    $this->actingAs($u)->get(route('school.accounts.index'))->assertForbidden();
});

it('aktivasi dengan token valid membuat akun aktif dan bisa login', function () {
    [$school] = sekolahDenganAdmin();
    $u = undang($school);

    aktivasi($u, tokenDari($u))->assertRedirect(route('login'));

    expect($u->fresh()->status)->toBe('active')->and($u->fresh()->email_verified_at)->not->toBeNull();
    $this->post('/login', ['login' => 'ani@contoh.id', 'password' => 'Rahasia#2026x']);
    $this->assertAuthenticatedAs($u);
});

it('token aktivasi salah atau dipakai dua kali ditolak', function () {
    [$school] = sekolahDenganAdmin();
    $u = undang($school);
    $token = tokenDari($u);

    aktivasi($u, 'token-ngawur')->assertSessionHasErrors('email');
    expect($u->fresh()->status)->toBe('invited');

    aktivasi($u, $token)->assertRedirect(route('login'));
    aktivasi($u, $token, 'PasswordBaru#2026')->assertSessionHasErrors('email');
});

it('akun yang ditangguhkan tidak bisa diaktifkan lewat token lama', function () {
    [$school] = sekolahDenganAdmin();
    $u = undang($school);
    $token = tokenDari($u);
    $u->forceFill(['status' => 'suspended'])->save();

    aktivasi($u, $token)->assertSessionHasErrors('email');
    expect($u->fresh()->status)->toBe('suspended');
});

it('pengguna multi-sekolah diarahkan memilih sekolah dan tidak bisa memilih sekolah lain', function () {
    $user = User::factory()->create();
    $a = School::factory()->active()->create();
    $b = School::factory()->active()->create();
    $c = School::factory()->active()->create();
    $a->members()->create(['user_id' => $user->id, 'role' => 'admin']);
    $b->members()->create(['user_id' => $user->id, 'role' => 'admin']);

    $this->actingAs($user)->get(route('school.accounts.index'))->assertRedirect(route('school.select'));

    $this->actingAs($user)->post(route('school.select.store'), ['school_id' => $c->id])->assertForbidden();
    $this->actingAs($user)->post(route('school.select.store'), ['school_id' => $a->id])
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('school_id', $a->id);
});