<?php

use App\Models\AcademicEvent;
use App\Models\AcademicTerm;
use App\Models\AuditLog;
use App\Models\ClassSubject;
use App\Models\Classroom;
use App\Models\ClassroomEnrollment;
use App\Models\School;
use App\Models\SchoolMember;
use App\Models\Subject;
use App\Models\User;

function sekolahAk(): array
{
    $school = School::factory()->active()->create();
    $admin = User::factory()->create();
    $school->members()->create(['user_id' => $admin->id, 'role' => 'admin']);

    return [$school, $admin];
}

function anggotaAk(School $school, string $role, string $status = 'active'): SchoolMember
{
    return $school->members()->create([
        'user_id' => User::factory()->create()->id, 'role' => $role, 'status' => $status,
        'nis' => $role === 'student' ? (string) random_int(10000, 99999) : null,
    ]);
}

function termAk(User $admin, array $o = [])
{
    return test()->actingAs($admin)->post(route('school.academic.terms.store'), array_merge([
        'year_name' => '2026/2027', 'semester' => 1, 'starts_on' => '2026-07-15', 'ends_on' => '2026-12-20',
    ], $o));
}

function kelasAk(User $admin, array $o = [])
{
    return test()->actingAs($admin)->post(route('school.academic.classrooms.store'), array_merge([
        'year_name' => '2026/2027', 'name' => '7A', 'grade' => '7',
    ], $o));
}

function mapelAk(User $admin, string $code = 'MTK', string $name = 'Matematika')
{
    return test()->actingAs($admin)->post(route('school.academic.subjects.store'), ['code' => $code, 'name' => $name]);
}

function ids(School $school): array
{
    return [
        'term' => AcademicTerm::withoutGlobalScopes()->where('school_id', $school->id)->orderBy('id')->first(),
        'class' => Classroom::withoutGlobalScopes()->where('school_id', $school->id)->first(),
        'subject' => Subject::withoutGlobalScopes()->where('school_id', $school->id)->first(),
    ];
}

function tugasAk(User $admin, $classId, $subjectId, $teacherId = null)
{
    return test()->actingAs($admin)->post(route('school.academic.assign', $classId), [
        'subject_id' => $subjectId, 'teacher_member_id' => $teacherId,
    ]);
}

it('admin membuat semester: status direncanakan dan tercatat di audit', function () {
    [$school, $admin] = sekolahAk();

    termAk($admin)->assertSessionHasNoErrors();

    $t = ids($school)['term'];
    expect($t->status)->toBe('planned')->and($t->school_id)->toBe($school->id);
    expect(AuditLog::where('action', 'academic.term_created')->exists())->toBeTrue();
});

it('menolak tahun ajaran tidak berurutan, tanggal terbalik, semester ganda, dan tumpang tindih', function () {
    [, $admin] = sekolahAk();

    termAk($admin, ['year_name' => '2026/2028'])->assertSessionHasErrors('year_name');
    termAk($admin, ['year_name' => '26/27'])->assertSessionHasErrors('year_name');
    termAk($admin, ['starts_on' => '2026-12-20', 'ends_on' => '2026-07-15'])->assertSessionHasErrors('ends_on');

    termAk($admin)->assertSessionHasNoErrors();
    termAk($admin)->assertSessionHasErrors('semester');
    termAk($admin, ['semester' => 2, 'starts_on' => '2026-12-01', 'ends_on' => '2027-06-20'])->assertSessionHasErrors('starts_on');
    expect(AcademicTerm::withoutGlobalScopes()->count())->toBe(1);
});

it('hanya satu semester aktif, dan semester tertutup tidak bisa dibuka lagi', function () {
    [$school, $admin] = sekolahAk();
    termAk($admin);
    termAk($admin, ['semester' => 2, 'starts_on' => '2027-01-05', 'ends_on' => '2027-06-20']);
    $s1 = AcademicTerm::withoutGlobalScopes()->where('semester', 1)->first();
    $s2 = AcademicTerm::withoutGlobalScopes()->where('semester', 2)->first();

    $this->actingAs($admin)->post(route('school.academic.terms.activate', $s1->id))->assertSessionHasNoErrors();
    $this->actingAs($admin)->post(route('school.academic.terms.activate', $s2->id))->assertSessionHasErrors('status');

    $this->actingAs($admin)->post(route('school.academic.terms.close', $s1->id))->assertSessionHasNoErrors();
    $this->actingAs($admin)->post(route('school.academic.terms.activate', $s2->id))->assertSessionHasNoErrors();
    $this->actingAs($admin)->post(route('school.academic.terms.activate', $s1->id))->assertSessionHasErrors('status');

    expect($s1->fresh()->status)->toBe('closed')->and($s2->fresh()->status)->toBe('active');
});

it('semester yang belum aktif tidak bisa ditutup', function () {
    [, $admin] = sekolahAk();
    termAk($admin);
    $t = AcademicTerm::withoutGlobalScopes()->first();

    $this->actingAs($admin)->post(route('school.academic.terms.close', $t->id))->assertSessionHasErrors('status');
    expect($t->fresh()->status)->toBe('planned');
});

it('status yang dikirim lewat request diabaikan', function () {
    [, $admin] = sekolahAk();

    termAk($admin, ['status' => 'active']);

    expect(AcademicTerm::withoutGlobalScopes()->first()->status)->toBe('planned');
});

it('kelas butuh tahun ajaran yang punya semester dan belum tertutup', function () {
    [, $admin] = sekolahAk();

    kelasAk($admin)->assertSessionHasErrors('year_name'); // belum ada semester

    termAk($admin);
    kelasAk($admin)->assertSessionHasNoErrors();

    $t = AcademicTerm::withoutGlobalScopes()->first();
    $this->actingAs($admin)->post(route('school.academic.terms.activate', $t->id));
    $this->actingAs($admin)->post(route('school.academic.terms.close', $t->id));

    kelasAk($admin, ['name' => '7B'])->assertSessionHasErrors('year_name'); // tahun ajaran tertutup
    expect(Classroom::withoutGlobalScopes()->count())->toBe(1);
});

it('nama kelas unik per tahun ajaran, kode mapel unik per sekolah', function () {
    [, $adminA] = sekolahAk();
    [, $adminB] = sekolahAk();
    termAk($adminA);
    termAk($adminA, ['year_name' => '2027/2028', 'starts_on' => '2027-07-15', 'ends_on' => '2027-12-20']);

    kelasAk($adminA)->assertSessionHasNoErrors();
    kelasAk($adminA)->assertSessionHasErrors('name');
    kelasAk($adminA, ['year_name' => '2027/2028'])->assertSessionHasNoErrors(); // tahun lain boleh

    mapelAk($adminA)->assertSessionHasNoErrors();
    mapelAk($adminA, 'mtk', 'Matematika Lain')->assertSessionHasErrors('code'); // huruf kecil dinormalkan
    $this->flushSession();
    mapelAk($adminB)->assertSessionHasNoErrors(); // sekolah lain boleh
});

it('penugasan guru: hanya guru aktif di sekolah yang sama, dan tidak menggandakan baris', function () {
    [$school, $admin] = sekolahAk();
    [$lain] = sekolahAk();
    termAk($admin); kelasAk($admin); mapelAk($admin);
    $i = ids($school);
    $guru1 = anggotaAk($school, 'teacher');
    $guru2 = anggotaAk($school, 'teacher');
    $murid = anggotaAk($school, 'student');
    $nonaktif = anggotaAk($school, 'teacher', 'suspended');
    $guruLain = anggotaAk($lain, 'teacher');

    tugasAk($admin, $i['class']->id, $i['subject']->id, $murid->id)->assertSessionHasErrors('teacher_member_id');
    tugasAk($admin, $i['class']->id, $i['subject']->id, $nonaktif->id)->assertSessionHasErrors('teacher_member_id');
    tugasAk($admin, $i['class']->id, $i['subject']->id, $guruLain->id)->assertSessionHasErrors('teacher_member_id');

    tugasAk($admin, $i['class']->id, $i['subject']->id, $guru1->id)->assertSessionHasNoErrors();
    tugasAk($admin, $i['class']->id, $i['subject']->id, $guru2->id)->assertSessionHasNoErrors();

    $links = ClassSubject::withoutGlobalScopes()->where('classroom_id', $i['class']->id)->get();
    expect($links)->toHaveCount(1)->and($links->first()->teacher_member_id)->toBe($guru2->id);
});

it('tahun ajaran yang sudah tertutup mengunci penugasan', function () {
    [$school, $admin] = sekolahAk();
    termAk($admin); kelasAk($admin); mapelAk($admin);
    $i = ids($school);
    $this->actingAs($admin)->post(route('school.academic.terms.activate', $i['term']->id));
    $this->actingAs($admin)->post(route('school.academic.terms.close', $i['term']->id));

    tugasAk($admin, $i['class']->id, $i['subject']->id)->assertSessionHasErrors('classroom');
    expect(ClassSubject::withoutGlobalScopes()->count())->toBe(0);
});

it('admin sekolah A tidak bisa mengubah data akademik sekolah B', function () {
    [$a, $adminA] = sekolahAk();
    [$b, $adminB] = sekolahAk();
    termAk($adminB); kelasAk($adminB); mapelAk($adminB);
    $milikB = ids($b);
    $this->flushSession();
    mapelAk($adminA, 'IPA', 'IPA');
    $mapelA = ids($a)['subject'];

    $this->flushSession();
    $this->actingAs($adminA)->post(route('school.academic.terms.activate', $milikB['term']->id))->assertNotFound();
    $this->actingAs($adminA)->post(route('school.academic.terms.close', $milikB['term']->id))->assertNotFound();
    $this->actingAs($adminA)->post(route('school.academic.assign', $milikB['class']->id), ['subject_id' => $mapelA->id])->assertNotFound();
    $this->actingAs($adminA)->post(route('school.academic.assign', $milikB['class']->id), ['subject_id' => $milikB['subject']->id])->assertNotFound();
    expect($milikB['term']->fresh()->status)->toBe('planned');
});

it('guru, murid, dan orang tua tidak bisa membuka atau mengubah struktur akademik', function () {
    [$school] = sekolahAk();

    foreach (['teacher', 'student', 'parent'] as $role) {
        $u = User::factory()->create();
        $school->members()->create(['user_id' => $u->id, 'role' => $role]);
        $this->flushSession();
        $this->actingAs($u)->get(route('school.academic.index'))->assertForbidden();
        termAk($u)->assertForbidden();
        kelasAk($u)->assertForbidden();
    }
    expect(AcademicTerm::withoutGlobalScopes()->count())->toBe(0);
});

it('halaman akademik menampilkan data sekolah sendiri saja', function () {
    [, $adminA] = sekolahAk();
    [, $adminB] = sekolahAk();
    termAk($adminA);
    termAk($adminB, ['year_name' => '2030/2031', 'starts_on' => '2030-07-15', 'ends_on' => '2030-12-20']);

    $this->flushSession();
    $this->actingAs($adminA)->get(route('school.academic.index'))->assertOk()
        ->assertInertia(fn ($p) => $p->has('terms', 1)->where('terms.0.year_name', '2026/2027'));
});

it('kalender akademik: admin membuat dan menghapus agenda, tahun tertutup mengunci', function () {
    [$school, $admin] = sekolahAk();
    termAk($admin);

    $this->actingAs($admin)->post(route('school.academic.events.store'), [
        'year_name' => '2026/2027',
        'title' => 'Libur Awal Tahun',
        'type' => 'holiday',
        'starts_on' => '2026-08-17',
        'ends_on' => '2026-08-17',
    ])->assertSessionHasNoErrors();

    $event = AcademicEvent::withoutGlobalScopes()->first();
    expect($event->school_id)->toBe($school->id)->and($event->type)->toBe('holiday');
    expect(AuditLog::where('action', 'academic.event_created')->exists())->toBeTrue();

    $t = AcademicTerm::withoutGlobalScopes()->first();
    $this->actingAs($admin)->post(route('school.academic.terms.activate', $t->id));
    $this->actingAs($admin)->post(route('school.academic.terms.close', $t->id));

    $this->actingAs($admin)->delete(route('school.academic.events.destroy', $event->id))->assertSessionHasErrors('event');
    expect(AcademicEvent::withoutGlobalScopes()->count())->toBe(1);
});

it('keanggotaan siswa: pendaftaran, penolakan ganda, dan riwayat pindah kelas tanpa menimpa data lama', function () {
    [$school, $admin] = sekolahAk();
    [$lain] = sekolahAk();
    termAk($admin);
    kelasAk($admin, ['name' => '7A', 'grade' => '7']);
    kelasAk($admin, ['name' => '7B', 'grade' => '7']);
    $c7A = Classroom::withoutGlobalScopes()->where('name', '7A')->first();
    $c7B = Classroom::withoutGlobalScopes()->where('name', '7B')->first();

    $siswa = anggotaAk($school, 'student');
    $guru = anggotaAk($school, 'teacher');
    $siswaLain = anggotaAk($lain, 'student');

    // Guru atau siswa sekolah lain ditolak
    $this->actingAs($admin)->post(route('school.academic.enroll', $c7A->id), [
        'student_member_id' => $guru->id, 'joined_on' => '2026-07-15',
    ])->assertSessionHasErrors('student_member_id');

    $this->actingAs($admin)->post(route('school.academic.enroll', $c7A->id), [
        'student_member_id' => $siswaLain->id, 'joined_on' => '2026-07-15',
    ])->assertSessionHasErrors('student_member_id');

    // Daftar ke 7A
    $this->actingAs($admin)->post(route('school.academic.enroll', $c7A->id), [
        'student_member_id' => $siswa->id, 'joined_on' => '2026-07-15',
    ])->assertSessionHasNoErrors();

    // Daftar ganda di tahun ajaran sama ditolak
    $this->actingAs($admin)->post(route('school.academic.enroll', $c7B->id), [
        'student_member_id' => $siswa->id, 'joined_on' => '2026-07-16',
    ])->assertSessionHasErrors('student_member_id');

    $en = ClassroomEnrollment::withoutGlobalScopes()->first();

    // Pindah kelas ke 7B
    $this->actingAs($admin)->post(route('school.academic.transfer', $en->id), [
        'target_classroom_id' => $c7B->id,
        'transfer_date' => '2026-08-01',
        'note' => 'Penyesuaian rombel',
    ])->assertSessionHasNoErrors();

    expect($en->fresh()->status)->toBe('transferred')
        ->and($en->fresh()->left_on->toDateString())->toBe('2026-08-01');

    $baru = ClassroomEnrollment::withoutGlobalScopes()->where('status', 'active')->first();
    expect($baru->classroom_id)->toBe($c7B->id)
        ->and($baru->joined_on->toDateString())->toBe('2026-08-01');
    expect(ClassroomEnrollment::withoutGlobalScopes()->count())->toBe(2);
});