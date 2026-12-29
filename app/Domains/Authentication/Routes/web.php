<?php

use App\Domains\Authentication\Controller\JenjangRoleController;
use App\Domains\Authentication\Controller\JenjangUserController;
use App\Domains\Authentication\Controller\RoleController;
use App\Domains\Authentication\Controller\UserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Middleware\EnsurePasswordIsChanged;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');

    Route::post('login', [AuthenticatedSessionController::class, 'store']);

    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])
        ->name('password.request');

    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
        ->name('password.email');

    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])
        ->name('password.reset');

    Route::post('reset-password', [NewPasswordController::class, 'store'])
        ->name('password.store');
});

Route::middleware(['auth', EnsureUserIsActive::class])->group(function () {
    Route::get('first-login-password', [PasswordController::class, 'editFirstLogin'])
        ->name('password.first-login.edit');

    Route::get('confirm-password', [ConfirmablePasswordController::class, 'show'])
        ->middleware(EnsurePasswordIsChanged::class)
        ->name('password.confirm');

    Route::post('confirm-password', [ConfirmablePasswordController::class, 'store'])
        ->middleware(EnsurePasswordIsChanged::class);

    Route::put('password', [PasswordController::class, 'update'])
        ->name('password.update');

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});

Route::middleware(['auth', EnsureUserIsActive::class, EnsurePasswordIsChanged::class])->group(function () {
    Route::get('/admin-jenjang/users', [JenjangUserController::class, 'index'])
        ->middleware('can:users.view')
        ->name('jenjang.users.index');

    Route::post('/admin-jenjang/users', [JenjangUserController::class, 'store'])
        ->middleware('can:users.create')
        ->name('jenjang.users.store');

    Route::put('/admin-jenjang/users/{managedUser}', [JenjangUserController::class, 'update'])
        ->middleware('can:users.update')
        ->name('jenjang.users.update');

    Route::delete('/admin-jenjang/users/{managedUser}', [JenjangUserController::class, 'destroy'])
        ->middleware('can:users.delete')
        ->name('jenjang.users.destroy');

    Route::get('/admin-jenjang/roles', [JenjangRoleController::class, 'index'])
        ->middleware('can:roles.view')
        ->name('jenjang.roles.index');

    Route::put('/admin-jenjang/roles/users/{managedUser}', [JenjangRoleController::class, 'update'])
        ->middleware('can:roles.assign-users')
        ->name('jenjang.roles.update');

    Route::get('/it-support/roles', [RoleController::class, 'index'])
        ->middleware('can:roles.view')
        ->name('roles.index');

    Route::post('/it-support/roles', [RoleController::class, 'store'])
        ->middleware('can:roles.create')
        ->name('roles.store');

    Route::put('/it-support/roles/{role}', [RoleController::class, 'update'])
        ->middleware('can:roles.update')
        ->name('roles.update');

    Route::delete('/it-support/roles/{role}', [RoleController::class, 'destroy'])
        ->middleware('can:roles.delete')
        ->name('roles.destroy');

    Route::get('/it-support/users', [UserController::class, 'index'])
        ->middleware('can:users.view')
        ->name('users.index');

    Route::get('/it-support/users/create', [UserController::class, 'create'])
        ->middleware('can:users.create')
        ->name('users.create');

    Route::post('/it-support/users', [UserController::class, 'store'])
        ->middleware('can:users.create')
        ->name('users.store');

    Route::get('/it-support/users/{managedUser}/edit', [UserController::class, 'edit'])
        ->middleware('can:users.update')
        ->name('users.edit');

    Route::put('/it-support/users/{managedUser}', [UserController::class, 'update'])
        ->middleware('can:users.update')
        ->name('users.update');

    Route::delete('/it-support/users/{managedUser}', [UserController::class, 'destroy'])
        ->middleware('can:users.delete')
        ->name('users.destroy');
});
