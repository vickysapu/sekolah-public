<?php

use App\Http\Controllers\Api\V1\SchoolApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::prefix('v1')->middleware('throttle:60,1')->group(function () {
    Route::get('/classrooms', [SchoolApiController::class, 'classrooms'])->middleware('school_api:academic.read');
    Route::get('/students', [SchoolApiController::class, 'students'])->middleware('school_api:students.read');
    Route::post('/webhooks/{provider}', [SchoolApiController::class, 'webhook']);
});
