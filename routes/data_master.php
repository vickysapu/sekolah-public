<?php
use App\Http\Controllers\School\MasterDataController as C;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'school', 'permission:masterdata.manage'])->prefix('sekolah/data-master')->name('school.master.')->group(function () {
    Route::get('/', [C::class, 'index'])->name('index');
    Route::post('/', [C::class, 'store'])->name('store');
    Route::post('/import', [C::class, 'import'])->name('import');
    Route::get('/export', [C::class, 'export'])->name('export');
    Route::post('/akun', [C::class, 'generate'])->middleware('throttle:10,1')->name('generate');
    Route::post('/nama-kelas', [C::class, 'storeClassName'])->name('classname');
    Route::post('/kelas', [C::class, 'storeClassroom'])->name('classroom');
});
