<?php

use Botble\RealEstate\Http\Controllers\CustomFieldController;
use Botble\RealEstate\Http\Controllers\Fronts\AccountPropertyController;
use Botble\RealEstate\Http\Controllers\Fronts\AccountReviewController;
use Botble\RealEstate\Http\Controllers\Fronts\ConsultController;
use Botble\RealEstate\Http\Controllers\Fronts\CouponController;
use Botble\RealEstate\Http\Controllers\Fronts\InvoiceController;
use Botble\RealEstate\Http\Controllers\Fronts\LoginController;
use Botble\RealEstate\Http\Controllers\Fronts\PublicAccountController;
use Botble\RealEstate\Http\Middleware\EnsureAccountIsApproved;
use Botble\RealEstate\Http\Middleware\LocaleMiddleware;
use Illuminate\Support\Facades\Route;

Route::group(['middleware' => ['web', 'core', 'account', EnsureAccountIsApproved::class, 'account.not_blocked', LocaleMiddleware::class]], function (): void {
    Route::prefix('account')->name('public.account.')->group(function (): void {
        Route::get('pending-approval', [PublicAccountController::class, 'getPendingApproval'])->name('pending-approval');
        Route::get('dashboard', [PublicAccountController::class, 'getDashboard'])->name('dashboard');
        Route::get('settings', [PublicAccountController::class, 'getSettings'])->name('settings');
        Route::post('settings', [PublicAccountController::class, 'postSettings'])->name('post.settings');
        Route::put('security', [PublicAccountController::class, 'postSecurity'])->name('post.security');
        Route::post('logout', [LoginController::class, 'logout'])->name('logout');

        Route::post('avatar', [PublicAccountController::class, 'postAvatar'])->name('avatar');
        Route::get('packages', [PublicAccountController::class, 'getPackages'])->name('packages');
        Route::get('transactions', [PublicAccountController::class, 'getTransactions'])->name('transactions');

        Route::prefix('coupon')->name('coupon.')->group(function (): void {
            Route::post('apply', [CouponController::class, 'apply'])->name('apply');
            Route::post('remove', [CouponController::class, 'remove'])->name('remove');
            Route::get('refresh/{id}', [CouponController::class, 'refresh'])->name('refresh');
        });

        Route::match(['GET', 'POST'], 'consults', [ConsultController::class, 'index'])->name('consults.index');
        Route::get('consults/{id}', [ConsultController::class, 'show'])->name('consults.show')->wherePrimaryKey();

        Route::match(['GET', 'POST'], 'reviews', [AccountReviewController::class, 'index'])->name('reviews.index');

        Route::prefix('ajax')->group(function (): void {
            Route::get('activity-logs', [PublicAccountController::class, 'getActivityLogs'])->name('activity-logs');
            Route::get('transactions', [PublicAccountController::class, 'ajaxGetTransactions'])->name('ajax.transactions');
            Route::post('upload', [PublicAccountController::class, 'postUpload'])->name('upload');
            Route::post('upload-from-editor', [PublicAccountController::class, 'postUploadFromEditor'])->name('upload-from-editor');
            Route::get('packages', [PublicAccountController::class, 'ajaxGetPackages'])->name('ajax.packages');
            Route::put('packages', [PublicAccountController::class, 'ajaxSubscribePackage'])->name('ajax.package.subscribe');
        });

        Route::get('packages/{id}/subscribe', [PublicAccountController::class, 'getSubscribePackage'])
            ->name('package.subscribe')
            ->wherePrimaryKey();
        Route::get('packages/{id}/subscribe/callback', [PublicAccountController::class, 'getPackageSubscribeCallback'])
            ->name('package.subscribe.callback')
            ->wherePrimaryKey();

        Route::prefix('properties')->name('properties.')->group(function (): void {
            Route::resource('', AccountPropertyController::class)->parameters(['' => 'property']);
            Route::post('renew/{id}', [AccountPropertyController::class, 'renew'])->name('renew')->wherePrimaryKey();
        });

        Route::prefix('invoices')
            ->name('invoices.')
            ->controller(InvoiceController::class)
            ->group(function (): void {
                Route::match(['GET', 'POST'], '/', 'index')->name('index');
                Route::get('{id}', 'show')->name('show')->wherePrimaryKey();
                Route::get('{id}/generate', [InvoiceController::class, 'generate'])->name('generate')->wherePrimaryKey();
            });

        Route::get('custom-fields/info', [CustomFieldController::class, 'getInfo'])
            ->name('custom-fields.get-info');
    });

    Route::post('payments/checkout', 'CheckoutController@postCheckout')->name('payments.checkout');
});

