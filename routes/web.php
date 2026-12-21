<?php

use App\Http\Controllers\ActivationController;
use App\Http\Controllers\Admin\SchoolReviewController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\School\AcademicController;
use App\Http\Controllers\School\AccountController;
use App\Http\Controllers\School\AccountImportController;
use App\Http\Controllers\School\AuditController;
use App\Http\Controllers\School\GuardianController;
use App\Http\Controllers\School\MemberProfileController;
use App\Http\Controllers\School\PeopleController;
use App\Http\Controllers\School\SettingsController;
use App\Http\Controllers\SchoolRegistrationController;
use App\Http\Controllers\SchoolSelectController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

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
});

// Super Admin
Route::middleware(['auth', 'super_admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/schools', [SchoolReviewController::class, 'index'])->name('schools.index');
    Route::get('/schools/{school}', [SchoolReviewController::class, 'show'])->name('schools.show');
    Route::post('/schools/{school}/transition', [SchoolReviewController::class, 'transition'])->name('schools.transition');
    Route::get('/schools/{school}/documents/{index}', [SchoolReviewController::class, 'document'])
        ->whereNumber('index')->name('schools.document');
});

require __DIR__.'/auth.php';