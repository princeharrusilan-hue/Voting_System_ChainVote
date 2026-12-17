<?php

use App\Http\Controllers\AccountSecurityController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\ForcePasswordChangeController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RecoveryCodeResetController;
use App\Http\Controllers\Auth\RegisteredUserController;
use Illuminate\Support\Facades\Route;

/*
| Self-registration is limited to the voter whitelist (Admin > Voter whitelist).
| Set VOTING_SELF_REGISTRATION=false to allow admin-created accounts only.
*/

Route::middleware('guest')->group(function () {
    Route::get('register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('register', [RegisteredUserController::class, 'store'])->middleware('throttle:register');

    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store']);

    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('password.email');

    // Recovery method 2: one-time recovery code (no email needed).
    Route::post('forgot-password/recovery-code', [RecoveryCodeResetController::class, 'store'])->name('password.recovery');

    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('reset-password', [NewPasswordController::class, 'store'])->name('password.store');
});

Route::middleware('auth')->group(function () {
    Route::get('confirm-password', [ConfirmablePasswordController::class, 'show'])->name('password.confirm');
    Route::post('confirm-password', [ConfirmablePasswordController::class, 'store']);

    Route::get('password/change', [ForcePasswordChangeController::class, 'edit'])->name('password.change');
    Route::put('password/change', [ForcePasswordChangeController::class, 'update'])->name('password.change.update');

    Route::get('account/security', [AccountSecurityController::class, 'show'])->name('account.security');
    Route::post('account/security/recovery-codes', [AccountSecurityController::class, 'regenerate'])->name('account.recovery-codes');

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});
