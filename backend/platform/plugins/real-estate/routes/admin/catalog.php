<?php

use Botble\RealEstate\Http\Controllers\DuplicatePropertyController;
use Botble\RealEstate\Http\Controllers\PropertyController;
use Illuminate\Support\Facades\Route;

// Properties
Route::group(['prefix' => 'properties', 'as' => 'property.'], function (): void {
    Route::resource('', 'PropertyController')->parameters(['' => 'property']);

    Route::group(['permission' => 'property.edit'], function (): void {
        Route::post('{property}/approve', [PropertyController::class, 'approve'])->name('approve')
            ->wherePrimaryKey();
        Route::post('{property}/reject', [PropertyController::class, 'reject'])->name('reject')
            ->wherePrimaryKey();
        Route::post('{property}/duplicate', [DuplicatePropertyController::class, '__invoke'])
            ->name('duplicate-property')
            ->wherePrimaryKey();
    });
});

// Projects
Route::group(['prefix' => 'projects', 'as' => 'project.'], function (): void {
    Route::resource('', 'ProjectController')
        ->parameters(['' => 'project']);
});

// Categories
Route::group(['prefix' => 'categories', 'as' => 'property_category.'], function (): void {
    Route::resource('', 'CategoryController')
        ->parameters(['' => 'category']);

    Route::put('update-tree', [
        'as' => 'update-tree',
        'uses' => 'CategoryController@updateTree',
        'permission' => 'property_category.edit',
    ]);

    Route::get('search', [
        'as' => 'search',
        'uses' => 'CategoryController@getSearch',
        'permission' => 'property_category.index',
    ]);
});

// Property Features
Route::group(['prefix' => 'property-features', 'as' => 'property_feature.'], function (): void {
    Route::resource('', 'FeatureController')
        ->parameters(['' => 'property_feature']);
});

// Project Styles (design styles for interior/architecture projects)
Route::group(['prefix' => 'project-styles', 'as' => 'project_style.'], function (): void {
    Route::resource('', 'ProjectStyleController')
        ->parameters(['' => 'project_style']);
});

// Facilities
Route::group(['prefix' => 'facilities', 'as' => 'facility.'], function (): void {
    Route::resource('', 'FacilityController')
        ->parameters(['' => 'facility']);
});

// Investors
Route::group(['prefix' => 'investors', 'as' => 'investor.'], function (): void {
    Route::resource('', 'InvestorController')
        ->parameters(['' => 'investor']);
});

