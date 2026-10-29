<?php

use Botble\RealEstate\Http\Middleware\EnsureApiAccountIsActive;
use Illuminate\Support\Facades\Route;

Route::group([
    'middleware' => 'api',
    'prefix' => 'api/v1',
    'namespace' => 'Botble\RealEstate\Http\Controllers\API',
], function (): void {
    
    // Public endpoints (no authentication required)
    
    // Properties
    Route::get('properties', 'PropertyController@index');
    Route::get('properties/search', 'PropertyController@getSearch');
    Route::get('properties/filters', 'PropertyController@getFilters');
    Route::get('properties/{slug}', 'PropertyController@findBySlug');
    Route::get('properties/id/{id}', 'PropertyController@show')->where('id', '[0-9]+');
    
    // Projects
    Route::get('projects', 'ProjectController@index');
    Route::get('projects/search', 'ProjectController@getSearch');
    Route::get('projects/filters', 'ProjectController@getFilters');
    Route::get('projects/{slug}/properties', 'ProjectController@getProperties');
    Route::get('projects/{slug}', 'ProjectController@findBySlug');
    Route::get('projects/id/{id}', 'ProjectController@show')->where('id', '[0-9]+');
    Route::get('projects/id/{id}/properties', 'ProjectController@getProperties')->where('id', '[0-9]+');
    
    // Categories
    Route::get('categories', 'CategoryController@index');
    Route::get('categories/filters', 'CategoryController@getFilters');
    Route::get('categories/{slug}/properties', 'CategoryController@getProperties');
    Route::get('categories/{slug}', 'CategoryController@findBySlug');
    Route::get('categories/id/{id}', 'CategoryController@show')->where('id', '[0-9]+');
    Route::get('categories/id/{id}/properties', 'CategoryController@getProperties')->where('id', '[0-9]+');
    
    // Features
    Route::get('features', 'FeatureController@index');
    Route::get('features/all', 'FeatureController@all');
    Route::get('features/{id}', 'FeatureController@show')->where('id', '[0-9]+');
    
    // Facilities
    Route::get('facilities', 'FacilityController@index');
    Route::get('facilities/all', 'FacilityController@all');
    Route::get('facilities/{id}', 'FacilityController@show')->where('id', '[0-9]+');

    // Investors
    Route::get('investors', 'InvestorController@index');
    Route::get('investors/{id}', 'InvestorController@show');
    Route::get('investors/{id}/projects', 'InvestorController@getProjects');

    // Packages (public catalogue)
    Route::get('packages', 'Account\PackageController@index');
    
    // Agents/Accounts
    Route::get('agents', 'AccountController@index');
    Route::get('agents/{id}', 'AccountController@show')->where('id', '[0-9]+');
    Route::get('agents/{id}/properties', 'AccountController@getProperties')->where('id', '[0-9]+');
    Route::get('agents/{id}/projects', 'AccountController@getProjects')->where('id', '[0-9]+');
    
    // Reviews (public read & global write)
    Route::get('properties/{property_id}/reviews', 'ReviewController@index');
    Route::get('reviews/{id}', 'ReviewController@show')->where('id', '[0-9]+');
    Route::post('reviews', 'ReviewController@store');
    
    // Consultation
    Route::post('consults', 'ConsultController@store');
    Route::post('consult', 'ConsultController@store');
    Route::get('consults/custom-fields', 'ConsultController@getCustomFields');

    // Home feed (one call for the mobile Home tab: banners, featured/latest properties,
    // featured projects, categories with counts, featured agents).
    Route::get('home', 'HomeController@index');

    // App boot config: feature flags, property enums ({value,label}), currencies + default,
    // mortgage-calculator defaults, contact info, UI texts, banners, navigation.
    Route::get('settings', 'SettingController@index');
    Route::get('settings/ui', 'SettingController@ui');
    Route::put('settings', 'SettingController@update');
    Route::post('settings', 'SettingController@update');
    Route::put('settings/ui', 'SettingController@update');
    Route::post('settings/ui', 'SettingController@update');
    Route::get('cost-estimation', 'SettingController@costEstimation');
    Route::post('cost-estimation/calculate', 'SettingController@calculateCostEstimation');
    Route::get('settings/cost-estimation', 'SettingController@costEstimation');
    Route::post('settings/cost-estimation/calculate', 'SettingController@calculateCostEstimation');

    // Currencies (currency switcher + price formatting).
    Route::get('currencies', 'CurrencyController@index');

    // Locations (search facets & pickers). Optional ?state_id / ?country_id / ?with_counts=1.
    Route::get('cities', 'LocationController@cities');
    Route::get('states', 'LocationController@states');

    // Account authentication (public). throttle:5,1 guards these credential/reset endpoints
    // against brute-force and spam, matching the car-manager API convention.
    Route::prefix('auth')->middleware('throttle:5,1')->group(function (): void {
        Route::post('register', 'AuthController@register');
        Route::post('login', 'AuthController@login');
        Route::post('forgot-password', 'AuthController@forgotPassword');
        Route::post('reset-password', 'AuthController@resetPassword');
    });

    // Authenticated endpoints (require auth:sanctum middleware)
    Route::group(['middleware' => ['auth:sanctum']], function (): void {

        // Account profile
        Route::get('account/profile', 'AccountController@profile');

        // Account self-service (authenticated owner only)
        Route::put('account/profile', 'ProfileController@update');
        Route::put('account/password', 'ProfileController@changePassword');
        Route::post('account/avatar', 'ProfileController@updateAvatar');
        Route::delete('account', 'ProfileController@destroy');

        // Authentication actions
        Route::post('auth/logout', 'AuthController@logout');

        // Referral programme (Refer & Earn). Top-level so ANY logged-in account can view its
        // code, progress and credit ledger — deliberately NOT behind EnsureApiAccountIsActive,
        // which gates the agent portal (account/*) on approval.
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

        // Agent portal (mirrors the web `account` dashboard, pure JSON). Sanctum authenticates
        // the Account; every action is scoped to the token owner, non-owned ids resolve to 404.
        Route::prefix('account')->group(function (): void {
            // Reachable even while pending/blocked so the app can surface the gate reason.
            Route::get('status', 'Account\StatusController@index');
            Route::get('activity-logs', 'Account\ActivityLogController@index');

            // Everything below requires an approved, not-blocked agent (403 JSON otherwise).
            Route::middleware(EnsureApiAccountIsActive::class)->group(function (): void {
                Route::get('dashboard', 'Account\DashboardController@index');

                // Properties (metadata declared first so it never collides with the {id} route).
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

                // Reviews received + consults (leads / inquiries)
                Route::get('reviews', 'Account\ReviewController@index');
                Route::get('consults', 'Account\ConsultController@index');
                Route::get('consults/{id}', 'Account\ConsultController@show')->where('id', '[0-9]+');
            });
        });

    });
});

/**
 * Session-backed endpoints opened by the app in a browser / WebView.
 *
 * Registered in the `web` middleware group ON PURPOSE: hosted payment gateways store state
 * in the session and redirect through several hops, all of which need one browser context
 * that HAS a session cookie (see Account\CheckoutController). The invoice PDF stream is a
 * short-lived SIGNED route so it needs no bearer token in the browser.
 */
Route::group([
    'middleware' => ['web', 'core'],
    'prefix' => 'api/v1',
    'namespace' => 'Botble\RealEstate\Http\Controllers\API',
], function (): void {
    Route::get('checkout/package/{id}', 'Account\CheckoutController@process')->where('id', '[0-9]+');

    Route::get('account/invoices/{id}/pdf', 'Account\InvoiceController@stream')
        ->where('id', '[0-9]+')
        ->name('api.account.invoices.pdf')
        ->middleware('signed');
});
