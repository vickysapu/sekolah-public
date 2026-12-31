<?php
use App\Http\Controllers\Admin\PermissionController as C;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'super_admin'])->prefix('admin/permissions')->name('admin.permissions.')->group(function () {
    Route::get('/', [C::class, 'index'])->name('index');
    Route::post('/', [C::class, 'save'])->name('store');
    Route::put('/{id}', [C::class, 'save'])->whereNumber('id')->name('update');
    Route::delete('/{id}', [C::class, 'destroy'])->whereNumber('id')->name('destroy');
});
