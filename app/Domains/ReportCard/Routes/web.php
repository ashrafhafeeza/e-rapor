<?php

use App\Domains\ReportCard\Controller\KepsekEraporPublicationController;
use App\Domains\ReportCard\Controller\KepsekRaporApprovalController;
use App\Domains\ReportCard\Controller\KepsekReportCardController;
use App\Domains\ReportCard\Controller\PengaturanRaporController;
use App\Domains\ReportCard\Controller\WakakurInitialValidationController;
use App\Domains\ReportCard\Controller\WaliKelasEkstrakurikulerController;
use App\Domains\ReportCard\Controller\WaliKelasPrestasiController;
use App\Domains\ReportCard\Controller\WaliKelasRaporContentController;
use App\Domains\ReportCard\Controller\WaliKelasReportCardPrintController;
use Illuminate\Support\Facades\Route;

Route::middleware('can:report-cards.validate')->prefix('/kepsek')->name('kepsek.')->group(function () {
    Route::get('/persetujuan-rapor', [KepsekRaporApprovalController::class, 'index'])
        ->name('report-cards.approvals.index');

    Route::post('/persetujuan-rapor/{rapor}/approve', [KepsekRaporApprovalController::class, 'store'])
        ->name('report-cards.approvals.store');

    Route::get('/persetujuan-rapor/approval/{approval}/qr', [KepsekRaporApprovalController::class, 'qr'])
        ->name('report-cards.approvals.qr');

    Route::get('/penerbitan-e-rapor', [KepsekEraporPublicationController::class, 'index'])
        ->name('report-cards.publications.index');

    Route::post('/penerbitan-e-rapor/{rapor}', [KepsekEraporPublicationController::class, 'store'])
        ->name('report-cards.publications.store');
});

Route::middleware('can:report-cards.view')->prefix('/kepsek')->name('kepsek.')->group(function () {
    Route::get('/data-rapor', [KepsekReportCardController::class, 'index'])
        ->name('report-cards.index');

    Route::get('/data-rapor/{rapor}', [KepsekReportCardController::class, 'show'])
        ->name('report-cards.show');
});

Route::get('/waka/validasi-awal', [WakakurInitialValidationController::class, 'index'])
    ->middleware('can:report-cards.initial-validate')
    ->name('report-cards.initial-validation.index');

Route::post('/waka/validasi-awal/{anggotaRombel}', [WakakurInitialValidationController::class, 'store'])
    ->middleware('can:report-cards.initial-validate')
    ->name('report-cards.initial-validation.store');

Route::get('/waka/pengaturan-rapor', [PengaturanRaporController::class, 'index'])
    ->middleware('can:assignments.manage')
    ->name('pengaturan-rapor.index');

Route::put('/waka/pengaturan-rapor/{sekolah}', [PengaturanRaporController::class, 'update'])
    ->middleware('can:assignments.manage')
    ->name('pengaturan-rapor.update');

Route::middleware('can:student-records.view')->prefix('/wali-kelas')->name('wali-kelas.')->group(function () {
    Route::get('/rapor/e-rapor', [WaliKelasReportCardPrintController::class, 'eReportIndex'])
        ->name('rapor-e.index');

    Route::get('/rapor/e-rapor/{anggotaRombel}/download', [WaliKelasReportCardPrintController::class, 'downloadPdf'])
        ->name('rapor-e.download');

    Route::post('/rapor/e-rapor/{anggotaRombel}/signature', [WaliKelasReportCardPrintController::class, 'signForQr'])
        ->middleware('can:student-records.create')
        ->name('rapor-e.sign');

    Route::get('/rapor/cetak', [WaliKelasReportCardPrintController::class, 'index'])
        ->name('rapor-cetak.index');

    Route::get('/rapor/cetak/{anggotaRombel}', [WaliKelasReportCardPrintController::class, 'show'])
        ->name('rapor-cetak.show');

    Route::get('/sikap', [WaliKelasRaporContentController::class, 'attitudeIndex'])
        ->name('sikap.index');

    Route::post('/sikap/{anggotaRombel}', [WaliKelasRaporContentController::class, 'storeAttitude'])
        ->middleware('can:student-records.create')
        ->name('sikap.store');

    Route::put('/sikap/{anggotaRombel}', [WaliKelasRaporContentController::class, 'updateAttitude'])
        ->middleware('can:student-records.update')
        ->name('sikap.update');

    Route::get('/catatan-wali', [WaliKelasRaporContentController::class, 'waliNoteIndex'])
        ->name('catatan-wali.index');

    Route::post('/catatan-wali/{anggotaRombel}', [WaliKelasRaporContentController::class, 'storeWaliNote'])
        ->middleware('can:student-records.create')
        ->name('catatan-wali.store');

    Route::put('/catatan-wali/{anggotaRombel}', [WaliKelasRaporContentController::class, 'updateWaliNote'])
        ->middleware('can:student-records.update')
        ->name('catatan-wali.update');

    Route::get('/nilai-ekstrakurikuler', [WaliKelasEkstrakurikulerController::class, 'index'])
        ->name('nilai-ekstrakurikuler.index');

    Route::post('/nilai-ekstrakurikuler/ekstrakurikuler', [WaliKelasEkstrakurikulerController::class, 'storeActivity'])
        ->middleware('can:student-records.create')
        ->name('nilai-ekstrakurikuler.ekstrakurikuler.store');

    Route::put('/nilai-ekstrakurikuler/ekstrakurikuler/{ekstrakurikuler}', [WaliKelasEkstrakurikulerController::class, 'updateActivity'])
        ->middleware('can:student-records.update')
        ->name('nilai-ekstrakurikuler.ekstrakurikuler.update');

    Route::delete('/nilai-ekstrakurikuler/ekstrakurikuler/{ekstrakurikuler}', [WaliKelasEkstrakurikulerController::class, 'destroyActivity'])
        ->middleware('can:student-records.delete')
        ->name('nilai-ekstrakurikuler.ekstrakurikuler.destroy');

    Route::post('/nilai-ekstrakurikuler/nilai', [WaliKelasEkstrakurikulerController::class, 'storeGrade'])
        ->middleware('can:student-records.create')
        ->name('nilai-ekstrakurikuler.nilai.store');

    Route::put('/nilai-ekstrakurikuler/nilai/{nilaiEkstrakurikuler}', [WaliKelasEkstrakurikulerController::class, 'updateGrade'])
        ->middleware('can:student-records.update')
        ->name('nilai-ekstrakurikuler.nilai.update');

    Route::delete('/nilai-ekstrakurikuler/nilai/{nilaiEkstrakurikuler}', [WaliKelasEkstrakurikulerController::class, 'destroyGrade'])
        ->middleware('can:student-records.delete')
        ->name('nilai-ekstrakurikuler.nilai.destroy');

    Route::get('/prestasi', [WaliKelasPrestasiController::class, 'index'])
        ->name('prestasi.index');

    Route::post('/prestasi', [WaliKelasPrestasiController::class, 'store'])
        ->middleware('can:student-records.create')
        ->name('prestasi.store');

    Route::put('/prestasi/{prestasi}', [WaliKelasPrestasiController::class, 'update'])
        ->middleware('can:student-records.update')
        ->name('prestasi.update');

    Route::delete('/prestasi/{prestasi}', [WaliKelasPrestasiController::class, 'destroy'])
        ->middleware('can:student-records.delete')
        ->name('prestasi.destroy');
});
