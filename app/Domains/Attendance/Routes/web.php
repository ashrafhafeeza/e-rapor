<?php

use App\Domains\Attendance\Controller\WaliKelasAbsensiController;
use Illuminate\Support\Facades\Route;

Route::middleware('can:attendance.view')->prefix('/wali-kelas')->name('wali-kelas.')->group(function () {
    Route::get('/absensi', [WaliKelasAbsensiController::class, 'index'])
        ->name('absensi.index');

    Route::post('/absensi', [WaliKelasAbsensiController::class, 'store'])
        ->middleware(['can:attendance.create', 'can:attendance.update'])
        ->name('absensi.store');
});
