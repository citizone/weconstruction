<?php

use Botble\RealEstate\Facades\RealEstateHelper;
use Botble\RealEstate\Http\Controllers\Fronts\ForgotPasswordController;
use Botble\RealEstate\Http\Controllers\Fronts\LoginController;
use Botble\RealEstate\Http\Controllers\Fronts\RegisterController;
use Botble\RealEstate\Http\Controllers\Fronts\ResetPasswordController;
use Illuminate\Support\Facades\Route;

Route::name('public.account.')->group(function (): void {
    Route::middleware('account.guest')->group(function (): void {
        Route::get(RealEstateHelper::getPageSlug('login'), [LoginController::class, 'showLoginForm'])->name('login');
        Route::post('login', [LoginController::class, 'login'])->name('login.post');
        Route::get(RealEstateHelper::getPageSlug('register'), [RegisterController::class, 'showRegistrationForm'])->name('register');
        Route::post('register', [RegisterController::class, 'register'])->name('register.post');
        Route::get('verify', [RegisterController::class, 'getVerify'])->name('verify');
        Route::get(RealEstateHelper::getPageSlug('reset_password'), [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
        Route::post('password/email', [ForgotPasswordController::class, 'sendResetLinkEmail'])->name('password.email');
        Route::get('password/reset/{token}', [ResetPasswordController::class, 'showResetForm'])->name('password.reset');
        Route::post('password/reset', [ResetPasswordController::class, 'reset'])->name('password.update');
    });

    Route::prefix('register/confirm')
        ->middleware(setting('verify_account_email', false) ? 'account.guest' : 'account')
        ->group(function (): void {
            Route::get('resend', [RegisterController::class, 'resendConfirmation'])->name('resend_confirmation');
            Route::get('{user}', [RegisterController::class, 'confirm'])->name('confirm');
        });
});

