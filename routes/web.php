<?php

use App\Http\Controllers\ActivationController;
use App\Http\Controllers\Admin\SchoolReviewController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\School\AcademicController;
use App\Http\Controllers\School\AcademicManagementController;
use App\Http\Controllers\School\AnalyticsController;
use App\Http\Controllers\School\AccountController;
use App\Http\Controllers\School\AccountImportController;
use App\Http\Controllers\School\AuditController;
use App\Http\Controllers\School\ExamController;
use App\Http\Controllers\School\GuardianController;
use App\Http\Controllers\School\LearningController;
use App\Http\Controllers\School\LibraryController;
use App\Http\Controllers\School\MemberProfileController;
use App\Http\Controllers\School\NotificationController;
use App\Http\Controllers\School\ParentPortalController;
use App\Http\Controllers\School\SupportController;
use App\Http\Controllers\School\PeopleController;
use App\Http\Controllers\School\RoleController;
use App\Http\Controllers\School\SettingsController;
use App\Http\Controllers\SchoolRegistrationController;
use App\Http\Controllers\SchoolSelectController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

Route::get('/health', function () {
    $dbOk = true;
    try {
        DB::select('select 1');
    } catch (\Throwable) {
        $dbOk = false;
    }

    $storageOk = is_writable(storage_path('app'));
    $ok = $dbOk && $storageOk;

    return response()->json([
        'status' => $ok ? 'ok' : 'degraded',
        'checks' => [
            'database' => $dbOk ? 'ok' : 'fail',
            'storage' => $storageOk ? 'ok' : 'fail',
        ],
    ], $ok ? 200 : 503);
})->name('health');

Route::get('/', function () {
    return Inertia::render('Landing', [
        'canLogin' => Route::has('login'),
    ]);
})->name('landing');

// Registrasi sekolah
Route::get('/daftar-sekolah', [SchoolRegistrationController::class, 'create'])->name('school.register');
Route::post('/daftar-sekolah', [SchoolRegistrationController::class, 'store'])
    ->middleware('throttle:5,10')->name('school.register.store');
Route::get('/daftar-sekolah/terkirim', [SchoolRegistrationController::class, 'done'])->name('school.register.done');

// Aktivasi akun undangan
Route::middleware('guest')->group(function () {
    Route::get('/aktivasi/{token}', [ActivationController::class, 'show'])->name('activation.show');
    Route::post('/aktivasi', [ActivationController::class, 'store'])
        ->middleware('throttle:10,1')->name('activation.store');
});

// Dashboard dan pilih sekolah
Route::get('/dashboard', function () {
    /** @var \App\Models\User $user */
    $user = auth()->user();

    if ($user->is_super_admin) {
        return redirect()->route('admin.schools.index');
    }

    return Inertia::render('Dashboard', [
        'isSchoolAdmin' => $user->memberships()->where('role', 'admin')->where('status', 'active')->exists(),
    ]);
})->middleware('auth')->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/pilih-sekolah', [SchoolSelectController::class, 'index'])->name('school.select');
    Route::post('/pilih-sekolah', [SchoolSelectController::class, 'store'])->name('school.select.store');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Admin sekolah
Route::middleware(['auth', 'verified', 'school'])->prefix('sekolah')->name('school.')->group(function () {
    Route::get('/akun', [AccountController::class, 'index'])->middleware('permission:accounts.view')->name('accounts.index');
    Route::post('/akun', [AccountController::class, 'store'])->middleware(['permission:accounts.manage', 'throttle:60,1'])->name('accounts.store');
    Route::patch('/akun/{id}/status', [AccountController::class, 'status'])->whereNumber('id')->middleware('permission:accounts.manage')->name('accounts.status');
    Route::post('/akun/{id}/undang-ulang', [AccountController::class, 'resend'])->whereNumber('id')->middleware(['permission:accounts.manage', 'throttle:20,1'])->name('accounts.resend');

    Route::get('/akun/impor', [AccountImportController::class, 'create'])->middleware('permission:accounts.import')->name('accounts.import');
    Route::get('/akun/impor/template', [AccountImportController::class, 'template'])->middleware('permission:accounts.import')->name('accounts.import.template');
    Route::post('/akun/impor', [AccountImportController::class, 'store'])->middleware(['permission:accounts.import', 'throttle:10,1'])->name('accounts.import.store');

    Route::get('/audit', [AuditController::class, 'index'])->middleware('permission:audit.view')->name('audit.index');

    Route::get('/pengaturan', [SettingsController::class, 'edit'])->middleware('permission:school.settings')->name('settings.edit');
    Route::post('/pengaturan', [SettingsController::class, 'update'])->middleware('permission:school.settings')->name('settings.update');
    Route::get('/pengaturan/logo', [SettingsController::class, 'logo'])->name('settings.logo');

    Route::get('/akun/{id}/profil', [MemberProfileController::class, 'edit'])->whereNumber('id')->middleware('permission:members.edit')->name('members.edit');
    Route::put('/akun/{id}/profil', [MemberProfileController::class, 'update'])->whereNumber('id')->middleware('permission:members.edit')->name('members.update');

    Route::get('/wali', [GuardianController::class, 'index'])->middleware('permission:guardians.manage')->name('guardians.index');
    Route::post('/wali', [GuardianController::class, 'store'])->middleware(['permission:guardians.manage', 'throttle:60,1'])->name('guardians.store');
    Route::post('/wali/{id}/verifikasi', [GuardianController::class, 'verify'])->whereNumber('id')->middleware('permission:guardians.manage')->name('guardians.verify');
    Route::post('/wali/{id}/cabut', [GuardianController::class, 'revoke'])->whereNumber('id')->middleware('permission:guardians.manage')->name('guardians.revoke');

    Route::get('/akademik', [AcademicController::class, 'index'])->middleware('permission:academic.view')->name('academic.index');
    Route::post('/akademik/semester', [AcademicController::class, 'storeTerm'])->middleware('permission:academic.manage')->name('academic.terms.store');
    Route::post('/akademik/semester/{id}/aktifkan', [AcademicController::class, 'activateTerm'])->whereNumber('id')->middleware('permission:academic.manage')->name('academic.terms.activate');
    Route::post('/akademik/semester/{id}/tutup', [AcademicController::class, 'closeTerm'])->whereNumber('id')->middleware('permission:academic.manage')->name('academic.terms.close');
    Route::post('/akademik/kelas', [AcademicController::class, 'storeClassroom'])->middleware('permission:academic.manage')->name('academic.classrooms.store');
    Route::post('/akademik/mapel', [AcademicController::class, 'storeSubject'])->middleware('permission:academic.manage')->name('academic.subjects.store');
    Route::post('/akademik/kelas/{id}/mapel', [AcademicController::class, 'assign'])->whereNumber('id')->middleware('permission:academic.manage')->name('academic.assign');
    Route::post('/akademik/kalender', [AcademicController::class, 'storeEvent'])->middleware('permission:academic.manage')->name('academic.events.store');
    Route::delete('/akademik/kalender/{id}', [AcademicController::class, 'destroyEvent'])->whereNumber('id')->middleware('permission:academic.manage')->name('academic.events.destroy');
    Route::post('/akademik/kelas/{id}/siswa', [AcademicController::class, 'enrollStudent'])->whereNumber('id')->middleware('permission:academic.manage')->name('academic.enroll');
    Route::post('/akademik/keanggotaan/{id}/pindah', [AcademicController::class, 'transferStudent'])->whereNumber('id')->middleware('permission:academic.manage')->name('academic.transfer');
    Route::get('/akademik/kelas', [AcademicController::class, 'classrooms'])->middleware('permission:academic.view')->name('academic.classrooms.index');
    Route::get('/akademik/penugasan', [AcademicController::class, 'assignments'])->middleware('permission:academic.view')->name('academic.assignments.index');
    Route::get('/akademik/kalender', [AcademicController::class, 'calendar'])->middleware('permission:academic.view')->name('academic.events.index');
    Route::get('/akademik/keanggotaan', [AcademicController::class, 'enrollments'])->middleware('permission:academic.view')->name('academic.enrollments.index');

    // Perpustakaan Digital (Fase 8)
    Route::get('/perpustakaan', [LibraryController::class, 'index'])->middleware('permission:library.view')->name('library.index');
    Route::post('/perpustakaan', [LibraryController::class, 'store'])->middleware('permission:library.manage')->name('library.store');
    Route::get('/perpustakaan/{id}', [LibraryController::class, 'show'])->whereNumber('id')->middleware('permission:library.view')->name('library.show');
    Route::patch('/perpustakaan/{id}', [LibraryController::class, 'update'])->whereNumber('id')->middleware('permission:library.manage')->name('library.update');
    Route::get('/perpustakaan/{id}/file', [LibraryController::class, 'file'])->whereNumber('id')->middleware('permission:library.view')->name('library.file');
    Route::post('/perpustakaan/{id}/bookmark', [LibraryController::class, 'storeBookmark'])->whereNumber('id')->middleware('permission:library.view')->name('library.bookmark.store');
    Route::delete('/perpustakaan/bookmark/{bookmarkId}', [LibraryController::class, 'destroyBookmark'])->whereNumber('bookmarkId')->middleware('permission:library.view')->name('library.bookmark.destroy');
    Route::post('/perpustakaan/{id}/progres', [LibraryController::class, 'updateProgress'])->whereNumber('id')->middleware('permission:library.view')->name('library.progress');

    // Materi & Tugas (Fase 9)
    Route::get('/pembelajaran', [LearningController::class, 'index'])->middleware('permission:materials.view')->name('learning.index');
    Route::post('/pembelajaran/materi', [LearningController::class, 'storeMaterial'])->middleware('permission:materials.manage')->name('learning.materials.store');
    Route::get('/pembelajaran/materi/{id}/file', [LearningController::class, 'materialFile'])->whereNumber('id')->middleware('permission:materials.view')->name('learning.materials.file');
    Route::post('/pembelajaran/tugas', [LearningController::class, 'storeAssignment'])->middleware('permission:assignments.manage')->name('learning.assignments.store');
    Route::post('/pembelajaran/tugas/{id}/kumpul', [LearningController::class, 'submitAssignment'])->whereNumber('id')->middleware('permission:assignments.submit')->name('learning.assignments.submit');
    Route::get('/pembelajaran/submission/{id}/file', [LearningController::class, 'submissionFile'])->whereNumber('id')->middleware('permission:assignments.view')->name('learning.submissions.file');
    Route::post('/pembelajaran/submission/{id}/nilai', [LearningController::class, 'gradeSubmission'])->whereNumber('id')->middleware('permission:assignments.manage')->name('learning.submissions.grade');

    // Ujian Online & Bank Soal (Fase 10)
    Route::get('/ujian', [ExamController::class, 'index'])->middleware('permission:exams.view')->name('exams.index');
    Route::post('/ujian/soal', [ExamController::class, 'storeQuestion'])->middleware('permission:exams.manage')->name('exams.questions.store');
    Route::post('/ujian', [ExamController::class, 'storeExam'])->middleware('permission:exams.manage')->name('exams.store');
    Route::get('/ujian/{id}/mulai', [ExamController::class, 'start'])->whereNumber('id')->middleware('permission:exams.take')->name('exams.start');
    Route::post('/ujian/attempt/{attemptId}/autosave', [ExamController::class, 'autosave'])->whereNumber('attemptId')->middleware('permission:exams.take')->name('exams.autosave');
    Route::post('/ujian/attempt/{attemptId}/submit', [ExamController::class, 'submit'])->whereNumber('attemptId')->middleware('permission:exams.take')->name('exams.submit');
    Route::post('/ujian/esai/{answerId}/nilai', [ExamController::class, 'gradeEssay'])->whereNumber('answerId')->middleware('permission:exams.manage')->name('exams.essay.grade');

    // Kehadiran, Penilaian & Raport (Fase 11)
    Route::get('/nilai', [AcademicManagementController::class, 'index'])->middleware('permission:grades.view')->name('grades.index');
    Route::post('/nilai/absensi', [AcademicManagementController::class, 'storeAttendance'])->middleware('permission:attendance.manage')->name('grades.attendance.store');
    Route::post('/nilai/komponen', [AcademicManagementController::class, 'storeComponent'])->middleware('permission:grades.manage')->name('grades.components.store');
    Route::post('/nilai/skor', [AcademicManagementController::class, 'storeGrade'])->middleware('permission:grades.manage')->name('grades.store');
    Route::post('/nilai/publikasikan', [AcademicManagementController::class, 'publishGrades'])->middleware('permission:grades.manage')->name('grades.publish');
    Route::post('/nilai/{id}/koreksi', [AcademicManagementController::class, 'correctGrade'])->whereNumber('id')->middleware('permission:grades.correct')->name('grades.correct');
    Route::post('/nilai/raport', [AcademicManagementController::class, 'generateReport'])->middleware('permission:reports.manage')->name('grades.report.generate');
    Route::get('/nilai/raport/{id}/pdf', [AcademicManagementController::class, 'reportPdf'])->whereNumber('id')->middleware('permission:reports.view')->name('grades.report.pdf');

    // Portal Orang Tua / Wali (Fase 12)
    Route::get('/orang-tua', [ParentPortalController::class, 'index'])->middleware('permission:parent.portal')->name('parent.index');
    Route::get('/orang-tua/raport/{reportCardId}/pdf', [ParentPortalController::class, 'reportPdf'])->whereNumber('reportCardId')->middleware('permission:parent.portal')->name('parent.report.pdf');

    // Pusat Notifikasi & Pengumuman (Fase 13)
    Route::get('/notifikasi', [NotificationController::class, 'index'])->middleware('permission:notifications.view')->name('notifications.index');
    Route::post('/notifikasi/{id}/baca', [NotificationController::class, 'markRead'])->whereNumber('id')->middleware('permission:notifications.view')->name('notifications.read');
    Route::post('/notifikasi/preferensi', [NotificationController::class, 'updatePreference'])->middleware('permission:notifications.view')->name('notifications.preferences');
    Route::post('/pengumuman', [NotificationController::class, 'storeAnnouncement'])->middleware('permission:announcements.manage')->name('announcements.store');

    // Helpdesk & Knowledge Base (Fase 17)
    Route::get('/bantuan', [SupportController::class, 'index'])->middleware('permission:support.view')->name('support.index');
    Route::post('/bantuan/tiket', [SupportController::class, 'storeTicket'])->middleware('permission:support.view')->name('support.tickets.store');
    Route::post('/bantuan/tiket/{id}/komentar', [SupportController::class, 'comment'])->whereNumber('id')->middleware('permission:support.view')->name('support.tickets.comment');
    Route::patch('/bantuan/tiket/{id}/status', [SupportController::class, 'updateStatus'])->whereNumber('id')->middleware('permission:support.manage')->name('support.tickets.status');
    Route::post('/bantuan/kb', [SupportController::class, 'storeArticle'])->middleware('permission:kb.manage')->name('support.kb.store');

    // Analitik & Pelaporan (Fase 19)
    Route::get('/analitik', [AnalyticsController::class, 'index'])->middleware('permission:analytics.view')->name('analytics.index');
    Route::get('/analitik/ekspor', [AnalyticsController::class, 'export'])->middleware('permission:analytics.view')->name('analytics.export');
});

// Super Admin
Route::middleware(['auth', 'super_admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/schools', [SchoolReviewController::class, 'index'])->name('schools.index');
    Route::get('/schools/{school}', [SchoolReviewController::class, 'show'])->name('schools.show');
    Route::post('/schools/{school}/transition', [SchoolReviewController::class, 'transition'])->name('schools.transition');
    Route::get('/schools/{school}/documents/{index}', [SchoolReviewController::class, 'document'])
        ->whereNumber('index')->name('schools.document');
});

Route::middleware(['auth', 'verified', 'school', 'permission:roles.manage'])
    ->prefix('sekolah/role')->name('school.roles.')->group(function () {
        Route::get('/', [RoleController::class, 'index'])->name('index');
        Route::post('/', [RoleController::class, 'store'])->middleware('throttle:30,1')->name('store');
        Route::put('/{id}', [RoleController::class, 'update'])->whereNumber('id')->name('update');
        Route::delete('/{id}', [RoleController::class, 'destroy'])->whereNumber('id')->name('destroy');
    });


require __DIR__.'/permissions.php';
require __DIR__.'/data_master.php';
require __DIR__.'/belajar.php';
require __DIR__.'/auth.php';