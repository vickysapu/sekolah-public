<?php
use App\Http\Controllers\Admin\SchoolAccessController as C;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'super_admin'])->prefix('admin/izin-sekolah')->name('admin.school-access.')->group(function () {
    Route::get('/', [C::class, 'index'])->name('index');
    Route::put('/{school}', [C::class, 'update'])->name('update');
});
