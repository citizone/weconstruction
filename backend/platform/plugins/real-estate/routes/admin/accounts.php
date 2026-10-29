<?php

use Botble\RealEstate\Http\Controllers\CouponController;
use Botble\RealEstate\Http\Controllers\UnverifiedAccountController;
use Illuminate\Support\Facades\Route;

// Accounts (Agents)
Route::group(['prefix' => 'accounts', 'as' => 'account.'], function (): void {
    Route::resource('', 'AccountController')
        ->parameters(['' => 'account']);

    Route::get('list', [
        'as' => 'list',
        'uses' => 'AccountController@getList',
        'permission' => 'account.index',
    ]);

    Route::get('view/{account}', [
        'as' => 'show',
        'uses' => 'AccountController@show',
        'permission' => 'account.edit',
    ])->wherePrimaryKey();

    Route::post('credits/{id}', [
        'as' => 'credits.add',
        'uses' => 'TransactionController@postCreate',
        'permission' => 'account.edit',
    ])->wherePrimaryKey();

    Route::post('verify-email/{id}', [
        'as' => 'verify-email',
        'uses' => 'AccountController@verifyEmail',
        'permission' => 'account.edit',
    ])->wherePrimaryKey();

    Route::put('{account}/verify', [
        'as' => 'verify',
        'uses' => 'AccountController@verify',
        'permission' => 'account.edit',
    ])->wherePrimaryKey();

    Route::put('{account}/unverify', [
        'as' => 'unverify',
        'uses' => 'AccountController@unverify',
        'permission' => 'account.edit',
    ])->wherePrimaryKey();
});

// Unverified Accounts Moderation
Route::prefix('unverified-accounts')->name('unverified-accounts.')->group(function (): void {
    Route::group(['permission' => 'unverified-accounts.index'], function (): void {
        Route::match(['POST', 'GET'], '/', [UnverifiedAccountController::class, 'index'])->name('index');
        Route::get('{id}', [UnverifiedAccountController::class, 'show'])->name('show')->wherePrimaryKey();
        Route::post('{id}/approve', [UnverifiedAccountController::class, 'approve'])->name('approve')->wherePrimaryKey();
        Route::post('{id}/reject', [UnverifiedAccountController::class, 'reject'])->name('reject')->wherePrimaryKey();
    });
});

// Packages
Route::group(['prefix' => 'packages', 'as' => 'package.'], function (): void {
    Route::resource('', 'PackageController')
        ->parameters(['' => 'package']);
});

// Coupons
Route::group(['prefix' => 'coupons', 'as' => 'coupons.'], function (): void {
    Route::resource('', CouponController::class)
        ->parameters(['' => 'coupon']);

    Route::post('generate-coupon', [
        'as' => 'generate-coupon',
        'uses' => 'CouponController@generateCouponCode',
        'permission' => 'coupons.index',
    ]);

    Route::delete('deletes', [
        'as' => 'deletes',
        'uses' => 'CouponController@deletes',
        'permission' => 'coupons.destroy',
    ]);
});

