<?php

use App\Domains\Assignment\Controller\KepalaSekolahController;
use App\Domains\Assignment\Controller\PenugasanGuruController;
use App\Domains\Assignment\Controller\WaliKelasController;
use Illuminate\Support\Facades\Route;

Route::get('/waka/penugasan-kepala-sekolah', [KepalaSekolahController::class, 'index'])
    ->middleware('can:assignments.manage')
    ->name('penugasan-kepala-sekolah.index');

Route::post('/waka/penugasan-kepala-sekolah', [KepalaSekolahController::class, 'store'])
    ->middleware('can:assignments.manage')
    ->name('penugasan-kepala-sekolah.store');

Route::get('/waka/penugasan-guru', [PenugasanGuruController::class, 'index'])
    ->middleware('can:assignments.manage')
    ->name('penugasan-guru.index');

Route::post('/waka/penugasan-guru', [PenugasanGuruController::class, 'store'])
    ->middleware('can:assignments.manage')
    ->name('penugasan-guru.store');

Route::put('/waka/mengajar/{mengajar}', [PenugasanGuruController::class, 'update'])
    ->middleware('can:assignments.manage')
    ->name('mengajar.update');

Route::patch('/waka/mengajar/{mengajar}/status', [PenugasanGuruController::class, 'updateStatus'])
    ->middleware('can:assignments.manage')
    ->name('mengajar.status');

Route::delete('/waka/mengajar/{mengajar}', [PenugasanGuruController::class, 'destroy'])
    ->middleware('can:assignments.manage')
    ->name('mengajar.destroy');

Route::get('/waka/penugasan-wali-kelas', [WaliKelasController::class, 'index'])
    ->middleware('can:assignments.manage')
    ->name('penugasan-wali-kelas.index');

Route::post('/waka/penugasan-wali-kelas/{rombel}', [WaliKelasController::class, 'store'])
    ->middleware('can:assignments.manage')
    ->name('penugasan-wali-kelas.store');
