<?php

use App\Http\Controllers\School\PermissionController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'school', 'permission:permissions.manage'])->prefix('sekolah')->name('school.')->group(function () {
    Route::get('/hak-akses', [PermissionController::class, 'index'])->name('permissions.index');
    Route::put('/hak-akses', [PermissionController::class, 'update'])->name('permissions.update');
});
