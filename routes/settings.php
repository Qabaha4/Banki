<?php

use App\Http\Controllers\Settings\AiConnectionController;
use App\Http\Controllers\Settings\PasscodeController;
use App\Http\Controllers\Settings\PasswordController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\TwoFactorAuthenticationController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::middleware('auth')->group(function () {
    Route::redirect('settings', '/settings/profile');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])
        ->middleware('throttle:6,1,password')
        ->name('profile.update');
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])
        ->middleware('throttle:6,1,password')
        ->name('profile.destroy');

    Route::get('settings/password', [PasswordController::class, 'edit'])->name('password.edit');

    Route::put('settings/password', [PasswordController::class, 'update'])
        ->middleware('throttle:6,1,password')
        ->name('password.update');

    Route::get('settings/appearance', function () {
        return Inertia::render('settings/Appearance');
    })->name('appearance.edit');

    Route::get('settings/two-factor', [TwoFactorAuthenticationController::class, 'show'])
        ->name('two-factor.show');

    Route::middleware('verified')->group(function () {
        Route::get('settings/ai', [AiConnectionController::class, 'index'])->name('ai.index');
        Route::patch('settings/ai/{connection}', [AiConnectionController::class, 'update'])
            ->middleware('throttle:app')
            ->name('ai.update');
        Route::delete('settings/ai/{connection}', [AiConnectionController::class, 'destroy'])
            ->middleware('throttle:app')
            ->name('ai.destroy');
    });

    Route::get('settings/passcode', [PasscodeController::class, 'show'])
        ->name('passcode.show');
    Route::post('settings/passcode', [PasscodeController::class, 'update'])
        ->middleware('throttle:6,1,password')
        ->name('passcode.update');
    Route::delete('settings/passcode', [PasscodeController::class, 'destroy'])
        ->middleware('throttle:6,1,password')
        ->name('passcode.destroy');
    Route::post('settings/passcode/dashboard-balance', [PasscodeController::class, 'toggleDashboardBalance'])
        ->middleware('throttle:passcode')
        ->name('passcode.dashboard-balance');
});
