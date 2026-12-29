<?php

use App\Domains\Maintenance\Controller\DatabaseBackupController;
use Illuminate\Support\Facades\Route;

Route::middleware('can:backups.view')->group(function () {
    Route::get('/it-support/backups', [DatabaseBackupController::class, 'index'])
        ->name('maintenance.backups.index');

    Route::get('/it-support/backups/{backup}/download', [DatabaseBackupController::class, 'download'])
        ->middleware('can:backups.download')
        ->name('maintenance.backups.download');
});

Route::post('/it-support/backups', [DatabaseBackupController::class, 'store'])
    ->middleware(['can:backups.view', 'can:backups.create'])
    ->name('maintenance.backups.store');
