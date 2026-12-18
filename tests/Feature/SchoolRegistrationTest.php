<?php

use App\Models\School;
use App\Models\SchoolMember;
use App\Models\User;
use App\Services\Schools\SchoolReviewService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => Storage::fake('local'));

function payload(array $o = []): array
{
    return array_merge([
        'name' => 'SMA Harapan Bangsa', 'npsn' => '12345678', 'level' => 'sma', 'ownership' => 'swasta',
        'address' => 'Jl. Merdeka 1', 'city' => 'Bandung', 'province' => 'Jawa Barat',
        'school_phone' => '022123456', 'school_email' => 'info@harapan.sch.id',
        'responsible_name' => 'Ibu Sari', 'responsible_position' => 'Kepala Sekolah', 'responsible_phone' => '08123456789',
        'teacher_count' => 20, 'student_count' => 300,
        'admin_name' => 'Pak Budi', 'admin_email' => 'budi@harapan.sch.id', 'admin_username' => 'budi.admin',
        'password' => 'Rahasia#2026x', 'password_confirmation' => 'Rahasia#2026x',
        'documents' => [UploadedFile::fake()->create('izin.pdf', 100, 'application/pdf')],
        'terms' => true,
    ], $o);
}

function daftar(array $o = []) { return test()->post(route('school.register.store'), payload($o)); }

it('mendaftarkan sekolah: sekolah submitted, admin pending', function () {
    daftar()->assertRedirect(route('school.register.done'));

    $school = School::firstWhere('npsn', '12345678');
    expect($school->status)->toBe('submitted')->and($school->documents)->toHaveCount(1);
    expect(User::firstWhere('username', 'budi.admin')->status)->toBe('pending');
    expect(SchoolMember::where('school_id', $school->id)->first()->status)->toBe('pending');
    Storage::disk('local')->assertExists($school->documents[0]['path']);
});

it('mengabaikan status dan super admin yang dikirim lewat request', function () {
    daftar(['status' => 'active', 'is_super_admin' => true, 'role' => 'admin']);

    expect(School::first()->status)->toBe('submitted');
    $u = User::firstWhere('username', 'budi.admin');
    expect($u->status)->toBe('pending')->and((bool) $u->is_super_admin)->toBeFalse();
});

it('menolak email atau username admin yang sudah ada', function () {
    User::factory()->create(['email' => 'budi@harapan.sch.id']);
    daftar()->assertSessionHasErrors('admin_email');
    expect(School::count())->toBe(0);
});

it('menolak username dengan @ dan dokumen berbahaya', function () {
    daftar(['admin_username' => 'a@b.c'])->assertSessionHasErrors('admin_username');
    daftar(['documents' => [UploadedFile::fake()->create('shell.php', 10)]])->assertSessionHasErrors('documents.0');
    expect(School::count())->toBe(0);
});

it('menolak email dengan karakter baris baru (CRLF)', function () {
    daftar(['admin_email' => "x@y.id\r\nBcc: a@b.id"])->assertSessionHasErrors('admin_email');
});

it('admin yang masih pending tidak bisa login', function () {
    daftar();
    $this->post('/login', ['login' => 'budi.admin', 'password' => 'Rahasia#2026x']);
    $this->assertGuest();
});

it('halaman verifikasi hanya untuk super admin', function () {
    $school = School::factory()->create(['status' => 'submitted']);

    $this->get(route('admin.schools.index'))->assertRedirect('/login');

    $biasa = User::factory()->create();
    $this->actingAs($biasa)->get(route('admin.schools.index'))->assertForbidden();
    $this->actingAs($biasa)->post(route('admin.schools.transition', $school), ['action' => 'approve'])->assertForbidden();
    $this->actingAs($biasa)->get(route('admin.schools.document', [$school, 0]))->assertForbidden();
});

it('super admin menyetujui sekolah dan admin bisa login', function () {
    daftar();
    $school = School::first();
    $sa = User::factory()->create(['is_super_admin' => true]);

    $this->actingAs($sa)->post(route('admin.schools.transition', $school), ['action' => 'review'])->assertSessionHasNoErrors();
    $this->actingAs($sa)->post(route('admin.schools.transition', $school), ['action' => 'approve'])->assertSessionHasNoErrors();

    expect($school->fresh()->status)->toBe('active');
    expect(User::firstWhere('username', 'budi.admin')->status)->toBe('active');
    expect(SchoolMember::where('school_id', $school->id)->first()->status)->toBe('active');

    auth()->logout();
    $this->post('/login', ['login' => 'budi.admin', 'password' => 'Rahasia#2026x']);
    $this->assertAuthenticated();
});

it('menolak transisi status yang tidak sah', function () {
    $school = School::factory()->create(['status' => 'submitted']);
    $sa = User::factory()->create(['is_super_admin' => true]);

    $this->actingAs($sa)->post(route('admin.schools.transition', $school), ['action' => 'approve'])
        ->assertSessionHasErrors('action');

    expect($school->fresh()->status)->toBe('submitted');
});

it('penolakan dan revisi wajib disertai catatan', function () {
    $school = School::factory()->create(['status' => 'under_review']);
    $sa = User::factory()->create(['is_super_admin' => true]);

    $this->actingAs($sa)->post(route('admin.schools.transition', $school), ['action' => 'reject'])
        ->assertSessionHasErrors('note');
    expect($school->fresh()->status)->toBe('under_review');
});

it('sekolah yang ditolak tidak mengaktifkan admin', function () {
    daftar();
    $school = School::first();
    $sa = User::factory()->create(['is_super_admin' => true]);

    app(SchoolReviewService::class)->transition($school, 'reject', 'Dokumen tidak valid', $sa);

    expect($school->fresh()->status)->toBe('rejected');
    expect(User::firstWhere('username', 'budi.admin')->status)->toBe('pending');
});

it('super admin dapat mengunduh dokumen, dan indeks tak valid memberi 404', function () {
    daftar();
    $school = School::first();
    $sa = User::factory()->create(['is_super_admin' => true]);

    $this->actingAs($sa)->get(route('admin.schools.document', [$school, 0]))->assertOk();
    $this->actingAs($sa)->get(route('admin.schools.document', [$school, 9]))->assertNotFound();
});