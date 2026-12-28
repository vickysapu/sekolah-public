<?php

use App\Models\AuditLog;
use App\Models\LibraryBook;
use App\Models\LibraryBookmark;
use App\Models\LibraryReadingProgress;
use App\Models\School;
use App\Models\SchoolMember;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function sekolahLib(): array
{
    $school = School::factory()->active()->create();
    $admin = User::factory()->create();
    $school->members()->create(['user_id' => $admin->id, 'role' => 'admin']);

    return [$school, $admin];
}

function anggotaLib(School $school, string $role): array
{
    $user = User::factory()->create();
    $member = $school->members()->create([
        'user_id' => $user->id,
        'role' => $role,
        'nis' => $role === 'student' ? (string) random_int(10000, 99999) : null,
    ]);

    return [$user, $member];
}

function pdfPalsu(): UploadedFile
{
    return UploadedFile::fake()->create('modul.pdf', 120, 'application/pdf');
}

it('guru/admin mengunggah buku sebagai draft ke storage privat dan tercatat di audit', function () {
    Storage::fake('local');
    [$school, $admin] = sekolahLib();

    $this->actingAs($admin)->post(route('school.library.store'), [
        'title' => 'Aljabar Dasar',
        'author' => 'Tim Guru',
        'category' => 'Matematika',
        'allow_download' => false,
        'file' => pdfPalsu(),
    ])->assertSessionHasNoErrors();

    $book = LibraryBook::withoutGlobalScopes()->first();
    expect($book->status)->toBe('draft')
        ->and($book->school_id)->toBe($school->id)
        ->and(Storage::disk('local')->exists($book->file_path))->toBeTrue();
    expect(AuditLog::where('action', 'library.book_uploaded')->exists())->toBeTrue();
});

it('siswa tidak bisa melihat atau mengunduh draft dan tidak bisa mengunduh buku yang menonaktifkan unduhan', function () {
    Storage::fake('local');
    [$school, $admin] = sekolahLib();
    [$siswa] = anggotaLib($school, 'student');

    $this->actingAs($admin)->post(route('school.library.store'), [
        'title' => 'Fisika',
        'author' => 'Guru Fisika',
        'category' => 'IPA',
        'allow_download' => false,
        'file' => pdfPalsu(),
    ])->assertSessionHasNoErrors();

    $book = LibraryBook::withoutGlobalScopes()->first();

    $this->flushSession();
    $this->actingAs($siswa)->get(route('school.library.show', $book->id))->assertForbidden();
    $this->actingAs($siswa)->get(route('school.library.file', $book->id))->assertForbidden();

    $this->flushSession();
    $this->actingAs($admin)->patch(route('school.library.update', $book->id), ['status' => 'published'])->assertSessionHasNoErrors();

    $this->flushSession();
    $this->actingAs($siswa)->get(route('school.library.file', $book->id))->assertOk();
    $this->actingAs($siswa)->get(route('school.library.file', ['id' => $book->id, 'download' => 1]))->assertForbidden();
});

it('ocr pending_review tidak bisa dipublikasikan sebelum diverifikasi', function () {
    Storage::fake('local');
    [, $admin] = sekolahLib();

    $this->actingAs($admin)->post(route('school.library.store'), [
        'title' => 'Biologi',
        'author' => 'Guru Bio',
        'category' => 'IPA',
        'extracted_text' => 'Teks hasil OCR mentah',
        'file' => pdfPalsu(),
    ]);

    $book = LibraryBook::withoutGlobalScopes()->first();
    expect($book->ocr_status)->toBe('pending_review');

    $this->actingAs($admin)->patch(route('school.library.update', $book->id), ['status' => 'published'])
        ->assertSessionHasErrors('status');

    $this->actingAs($admin)->patch(route('school.library.update', $book->id), [
        'ocr_status' => 'verified',
        'status' => 'published',
    ])->assertSessionHasNoErrors();
});

it('progres baca dan bookmark terisolasi per pengguna dan antar sekolah', function () {
    Storage::fake('local');
    [$schoolA, $adminA] = sekolahLib();
    [$schoolB, $adminB] = sekolahLib();
    [$s1] = anggotaLib($schoolA, 'student');
    [$s2] = anggotaLib($schoolA, 'student');

    $this->actingAs($adminA)->post(route('school.library.store'), [
        'title' => 'Sejarah',
        'author' => 'Guru Sejarah',
        'category' => 'IPS',
        'file' => pdfPalsu(),
    ]);
    $book = LibraryBook::withoutGlobalScopes()->first();
    $this->actingAs($adminA)->patch(route('school.library.update', $book->id), ['status' => 'published']);

    $this->flushSession();
    $this->actingAs($s1)->post(route('school.library.progress', $book->id), ['current_page' => 5, 'total_pages' => 10])->assertSessionHasNoErrors();
    $this->actingAs($s1)->post(route('school.library.bookmark.store', $book->id), ['page_number' => 5, 'note' => 'Bab penting'])->assertSessionHasNoErrors();

    $this->flushSession();
    $this->actingAs($s2)->post(route('school.library.progress', $book->id), ['current_page' => 2, 'total_pages' => 10])->assertSessionHasNoErrors();

    expect(LibraryReadingProgress::withoutGlobalScopes()->count())->toBe(2);
    expect(LibraryBookmark::withoutGlobalScopes()->count())->toBe(1);

    // Siswa 2 tidak bisa menghapus bookmark siswa 1
    $bm = LibraryBookmark::withoutGlobalScopes()->first();
    $this->actingAs($s2)->delete(route('school.library.bookmark.destroy', $bm->id))->assertNotFound();

    // Admin sekolah B tidak bisa melihat buku sekolah A
    $this->flushSession();
    $this->actingAs($adminB)->get(route('school.library.show', $book->id))->assertNotFound();
    $this->actingAs($adminB)->get(route('school.library.file', $book->id))->assertNotFound();
});
