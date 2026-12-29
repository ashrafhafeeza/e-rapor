<?php

use App\Domains\Assessment\Controller\GuruMapelAssessmentController;
use App\Domains\Assessment\Controller\KkmController;
use App\Domains\Assessment\Controller\KomponenPenilaianController;
use App\Domains\Assessment\Controller\WaliKelasAssessmentController;
use Illuminate\Support\Facades\Route;

Route::get('/waka/komponen-penilaian', [KomponenPenilaianController::class, 'index'])
    ->middleware('can:assignments.manage')
    ->name('komponen-penilaian.index');

Route::post('/waka/komponen-penilaian', [KomponenPenilaianController::class, 'store'])
    ->middleware('can:assignments.manage')
    ->name('komponen-penilaian.store');

Route::put('/waka/komponen-penilaian/{komponenPenilaian}', [KomponenPenilaianController::class, 'update'])
    ->middleware('can:assignments.manage')
    ->name('komponen-penilaian.update');

Route::delete('/waka/komponen-penilaian/{komponenPenilaian}', [KomponenPenilaianController::class, 'destroy'])
    ->middleware('can:assignments.manage')
    ->name('komponen-penilaian.destroy');

Route::get('/waka/kkm', [KkmController::class, 'index'])
    ->middleware('can:assignments.manage')
    ->name('kkm.index');

Route::post('/waka/kkm', [KkmController::class, 'store'])
    ->middleware('can:assignments.manage')
    ->name('kkm.store');

Route::put('/waka/kkm/{mapelRombel}', [KkmController::class, 'update'])
    ->middleware('can:assignments.manage')
    ->name('kkm.update');

Route::middleware('can:grades.view')->prefix('/guru-mapel')->name('guru-mapel.')->group(function () {
    Route::get('/jadwal', [GuruMapelAssessmentController::class, 'jadwal'])
        ->name('jadwal.index');

    Route::get('/data-siswa', [GuruMapelAssessmentController::class, 'students'])
        ->name('data-siswa.index');

    Route::get('/input-nilai', [GuruMapelAssessmentController::class, 'inputGrades'])
        ->name('input-nilai.index');

    Route::post('/input-nilai', [GuruMapelAssessmentController::class, 'storeGrades'])
        ->middleware(['can:grades.create', 'can:grades.update'])
        ->name('input-nilai.store');

    Route::get('/data-nilai', [GuruMapelAssessmentController::class, 'gradeResults'])
        ->name('data-nilai.index');

    Route::get('/kkm', [GuruMapelAssessmentController::class, 'kkm'])
        ->name('kkm.index');

    Route::post('/kkm', [GuruMapelAssessmentController::class, 'storeKkm'])
        ->middleware('can:grades.update')
        ->name('kkm.store');

    Route::put('/kkm/{mengajar}', [GuruMapelAssessmentController::class, 'updateKkm'])
        ->middleware('can:grades.update')
        ->name('kkm.update');

    Route::patch('/kkm/{mengajar}/status', [GuruMapelAssessmentController::class, 'updateKkmStatus'])
        ->middleware('can:grades.update')
        ->name('kkm.status');
});

Route::middleware('can:grades.view')->prefix('/wali-kelas')->name('wali-kelas.')->group(function () {
    Route::get('/data-nilai', [WaliKelasAssessmentController::class, 'grades'])
        ->name('data-nilai.index');

    Route::get('/verifikasi-nilai', [WaliKelasAssessmentController::class, 'verification'])
        ->name('verifikasi-nilai.index');
});
