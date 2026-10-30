<?php

use Illuminate\Support\Facades\Route;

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

// Home feed
Route::get('home', 'HomeController@index');

// Dedicated RESTful APIs for Frontend Pages
Route::prefix('pages')->group(function (): void {
    Route::get('home', 'PageApiController@home');
    Route::get('about', 'PageApiController@about');
    Route::get('services', 'PageApiController@services');
    Route::get('services/{slug}', 'PageApiController@serviceDetail');
    Route::get('models', 'PageApiController@models');
    Route::get('models/{slugOrId}', 'PageApiController@modelDetail');
    Route::get('pricing', 'PageApiController@pricing');
    Route::post('pricing/calculate', 'SettingController@calculateCostEstimation');
    Route::get('blogs', 'PageApiController@blogs');
    Route::get('blogs/{slugOrId}', 'PageApiController@blogDetail');
    Route::get('contact', 'PageApiController@contact');
    Route::get('general', 'PageApiController@general');
});

// App boot config & Settings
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

// Currencies
Route::get('currencies', 'CurrencyController@index');

// Locations
Route::get('cities', 'LocationController@cities');
Route::get('states', 'LocationController@states');

