<?php

use App\Domains\ReportCard\Controller\ReportCardSignatureVerificationController;
use App\Domains\ReportCard\Controller\ReportCardFinalApprovalVerificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Middleware\EnsurePasswordIsChanged;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/verify/{token}', ReportCardSignatureVerificationController::class)
    ->middleware('signed')
    ->name('report-card-signatures.verify');

Route::get('/verify-final/{token}', ReportCardFinalApprovalVerificationController::class)
    ->middleware('signed')
    ->name('report-card-final-approvals.verify');

Route::middleware(['auth', EnsureUserIsActive::class, EnsurePasswordIsChanged::class])->group(function () {
    require app_path('Domains/Administration/Routes/web.php');
    require app_path('Domains/Assignment/Routes/web.php');
    require app_path('Domains/Assessment/Routes/web.php');
    require app_path('Domains/Attendance/Routes/web.php');
    require app_path('Domains/Maintenance/Routes/web.php');
    require app_path('Domains/ReportCard/Routes/web.php');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
