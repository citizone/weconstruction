<?php

use Botble\RealEstate\Http\Middleware\EnsureApiAccountIsActive;
use Illuminate\Support\Facades\Route;

// Account profile
Route::get('account/profile', 'AccountController@profile');

// Account self-service (authenticated owner only)
Route::put('account/profile', 'ProfileController@update');
Route::put('account/password', 'ProfileController@changePassword');
Route::post('account/avatar', 'ProfileController@updateAvatar');
Route::delete('account', 'ProfileController@destroy');

// Authentication actions
Route::post('auth/logout', 'AuthController@logout');

// Referral programme (Refer & Earn)
Route::get('referral', 'ReferralController@index');
Route::get('referral/credits', 'ReferralController@credits');

// Reviews (authenticated actions)
Route::post('properties/{property_id}/reviews', 'ReviewController@store')->where('property_id', '[0-9]+');
Route::put('reviews/{id}', 'ReviewController@update')->where('id', '[0-9]+');
Route::delete('reviews/{id}', 'ReviewController@destroy')->where('id', '[0-9]+');

// Saved properties (account-scoped wishlist)
Route::get('account/saved-properties', 'FavoriteController@index');
Route::post('properties/{id}/save', 'FavoriteController@store')->where('id', '[0-9]+');
Route::delete('properties/{id}/save', 'FavoriteController@destroy')->where('id', '[0-9]+');

// Agent portal (mirrors the web `account` dashboard, pure JSON)
Route::prefix('account')->group(function (): void {
    // Reachable even while pending/blocked
    Route::get('status', 'Account\StatusController@index');
    Route::get('activity-logs', 'Account\ActivityLogController@index');

    // Requires approved, not-blocked agent
    Route::middleware(EnsureApiAccountIsActive::class)->group(function (): void {
        Route::get('dashboard', 'Account\DashboardController@index');

        // Properties
        Route::get('properties/metadata', 'Account\MetadataController@index');
        Route::get('properties', 'Account\PropertyController@index');
        Route::post('properties', 'Account\PropertyController@store');
        Route::get('properties/{id}', 'Account\PropertyController@show')->where('id', '[0-9]+');
        Route::put('properties/{id}', 'Account\PropertyController@update')->where('id', '[0-9]+');
        Route::delete('properties/{id}', 'Account\PropertyController@destroy')->where('id', '[0-9]+');
        Route::post('properties/{id}/images', 'Account\PropertyMediaController@uploadImages')->where('id', '[0-9]+');
        Route::post('properties/{id}/renew', 'Account\PropertyController@renew')->where('id', '[0-9]+');
        Route::post('upload', 'Account\PropertyMediaController@upload');

        // Packages & credits
        Route::get('packages', 'Account\PackageController@index');
        Route::post('packages/{id}/subscribe', 'Account\PackageController@subscribe')->where('id', '[0-9]+');

        // Transactions & invoices
        Route::get('transactions', 'Account\TransactionController@index');
        Route::get('invoices', 'Account\InvoiceController@index');
        Route::get('invoices/{id}', 'Account\InvoiceController@show')->where('id', '[0-9]+');
        Route::get('invoices/{id}/download', 'Account\InvoiceController@download')->where('id', '[0-9]+');

        // Reviews received + consults
        Route::get('reviews', 'Account\ReviewController@index');
        Route::get('consults', 'Account\ConsultController@index');
        Route::get('consults/{id}', 'Account\ConsultController@show')->where('id', '[0-9]+');
    });
});

