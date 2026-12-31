<?php

use App\Http\Controllers\School\DataRequestController;
use App\Http\Controllers\School\GradeAppealController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'school'])->prefix('sekolah')->name('school.')->group(function () {
    Route::get('/data-saya', [DataRequestController::class, 'index'])->middleware('permission')->name('requests.index');
    Route::post('/data-saya', [DataRequestController::class, 'store'])->middleware(['permission', 'throttle:5,10'])->name('requests.store');
    Route::patch('/data-saya/{id}', [DataRequestController::class, 'update'])->whereNumber('id')->middleware('permission')->name('requests.update');

    Route::get('/keberatan', [GradeAppealController::class, 'index'])->middleware('permission')->name('appeals.index');
    Route::post('/keberatan', [GradeAppealController::class, 'store'])->middleware(['permission', 'throttle:10,1'])->name('appeals.store');
    Route::post('/keberatan/{id}', [GradeAppealController::class, 'decide'])->whereNumber('id')->middleware('permission')->name('appeals.decide');
});
