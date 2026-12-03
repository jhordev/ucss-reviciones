<?php

use App\Http\Controllers\Settings\GoogleMailAccountController;
use App\Http\Controllers\Settings\MailSettingController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', '/settings/profile');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('settings/security', [SecurityController::class, 'edit'])
        ->middleware(RequirePassword::class)
        ->name('security.edit');

    Route::put('settings/password', [SecurityController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');

    Route::inertia('settings/appearance', 'settings/appearance')->name('appearance.edit');
});

Route::middleware(['auth', 'verified', 'can:perform-reviews'])->group(function () {
    Route::get('settings/mail', [MailSettingController::class, 'edit'])->name('mail-settings.edit');
    Route::put('settings/mail', [MailSettingController::class, 'update'])->name('mail-settings.update');
    Route::post('settings/mail/test', [MailSettingController::class, 'test'])
        ->middleware('throttle:5,1')
        ->name('mail-settings.test');

    Route::get('settings/mail/google', [GoogleMailAccountController::class, 'redirect'])->name('mail-settings.google.redirect');
    Route::post('settings/mail/google', [GoogleMailAccountController::class, 'connect'])
        ->middleware('throttle:10,1')
        ->name('mail-settings.google.connect');
    Route::delete('settings/mail/google', [GoogleMailAccountController::class, 'disconnect'])->name('mail-settings.google.disconnect');
});
