<?php

use App\Models\AuditLog;
use App\Models\School;
use App\Models\SchoolMember;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => Storage::fake('local'));

function sekolah6(string $role = 'admin'): array
{
    $school = School::factory()->active()->create();
    $user = User::factory()->create();
    $member = $school->members()->create(['user_id' => $user->id, 'role' => $role]);

    return [$school, $user, $member];
}

it('admin menyimpan pengaturan dan logo, dan tercatat di audit', function () {
    [$school, $admin] = sekolah6();

    $this->actingAs($admin)->post(route('school.settings.update'), [
        'contact_email' => 'info@sekolah.id', 'academic_year' => '2026/2027',
        'logo' => UploadedFile::fake()->image('logo.png'),
    ])->assertSessionHasNoErrors();

    $s = $school->fresh()->settings;
    expect($s['academic_year'])->toBe('2026/2027');
    Storage::disk('local')->assertExists($s['logo']);
    expect(AuditLog::where('action', 'school.settings_updated')->exists())->toBeTrue();
    $this->actingAs($admin)->get(route('school.settings.logo'))->assertOk();
});

it('menolak logo bukan gambar, tahun ajaran salah, dan email dengan CRLF', function () {
    [, $admin] = sekolah6();

    $this->actingAs($admin)->post(route('school.settings.update'), [
        'logo' => UploadedFile::fake()->create('x.php', 10),
        'academic_year' => '26-27',
        'contact_email' => "a@b.id\r\nBcc: x@y.id",
    ])->assertSessionHasErrors(['logo', 'academic_year', 'contact_email']);
});

it('guru dan murid tidak bisa membuka pengaturan atau profil anggota', function () {
    foreach (['teacher', 'student', 'parent'] as $role) {
        [, $u, $m] = sekolah6($role);
        $this->actingAs($u)->get(route('school.settings.edit'))->assertForbidden();
        $this->actingAs($u)->post(route('school.settings.update'), [])->assertForbidden();
        $this->actingAs($u)->get(route('school.members.edit', $m->id))->assertForbidden();
    }
});

it('logo satu sekolah tidak dapat diambil sekolah lain', function () {
    [, $adminA] = sekolah6();
    [$b, $adminB] = sekolah6();
    $this->actingAs($adminB)->post(route('school.settings.update'), ['logo' => UploadedFile::fake()->image('b.png')]);

    $this->flushSession();

    $this->actingAs($adminA)->get(route('school.settings.logo'))->assertNotFound();
});

it('admin mengisi profil murid dan NISN, field di luar daftar putih diabaikan', function () {
    [$school, $admin] = sekolah6();
    $murid = $school->members()->create(['user_id' => User::factory()->create()->id, 'role' => 'student', 'nis' => '1001']);

    $this->actingAs($admin)->put(route('school.members.update', $murid->id), [
        'nisn' => '1234567890', 'gender' => 'L', 'entry_year' => 2024, 'role' => 'admin', 'status' => 'suspended', 'nip' => 'x',
    ])->assertSessionHasNoErrors();

    $murid->refresh();
    expect($murid->nisn)->toBe('1234567890')->and($murid->profile)->toBe(['gender' => 'L', 'entry_year' => 2024]);
    expect($murid->role)->toBe('student')->and($murid->status)->toBe('active');
});

it('NISN unik per sekolah: sama di sekolah lain boleh, sama di sekolah sendiri ditolak', function () {
    [$a, $adminA] = sekolah6();
    [$b, $adminB] = sekolah6();
    $m1 = $a->members()->create(['user_id' => User::factory()->create()->id, 'role' => 'student', 'nis' => '1', 'nisn' => '1111111111']);
    $m2 = $a->members()->create(['user_id' => User::factory()->create()->id, 'role' => 'student', 'nis' => '2']);
    $m3 = $b->members()->create(['user_id' => User::factory()->create()->id, 'role' => 'student', 'nis' => '1']);

    $this->actingAs($adminA)->put(route('school.members.update', $m2->id), ['nisn' => '1111111111'])->assertSessionHasErrors('nisn');
    $this->actingAs($adminB)->put(route('school.members.update', $m3->id), ['nisn' => '1111111111'])->assertSessionHasNoErrors();
});

it('admin sekolah A tidak bisa melihat atau mengubah profil anggota sekolah B', function () {
    [, $adminA] = sekolah6();
    [, , $milikB] = sekolah6('teacher');

    $this->actingAs($adminA)->get(route('school.members.edit', $milikB->id))->assertNotFound();
    $this->actingAs($adminA)->put(route('school.members.update', $milikB->id), ['phone' => '08'])->assertNotFound();
});

it('audit profil hanya mencatat nama field, bukan isinya', function () {
    [$school, $admin] = sekolah6();
    $guru = $school->members()->create(['user_id' => User::factory()->create()->id, 'role' => 'teacher']);

    $this->actingAs($admin)->put(route('school.members.update', $guru->id), ['phone' => '081234567890']);

    $log = AuditLog::where('action', 'member.profile_updated')->first();
    expect(json_encode($log->meta))->not->toContain('081234567890');
});