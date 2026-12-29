<?php

use App\Http\Controllers\School\AssistantController;
use App\Http\Controllers\School\ProgressController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'school', 'school.role:admin,teacher,student'])->prefix('sekolah')->name('school.')->group(function () {
    Route::get('/asisten', [AssistantController::class, 'index'])->name('assistant.index');
    Route::post('/asisten', [AssistantController::class, 'ask'])->middleware('throttle:20,1')->name('assistant.ask');
    Route::post('/asisten/{id}/umpan-balik', [AssistantController::class, 'feedback'])->whereNumber('id')->name('assistant.feedback');
    Route::get('/progres', [ProgressController::class, 'index'])->name('progress.index');
});
