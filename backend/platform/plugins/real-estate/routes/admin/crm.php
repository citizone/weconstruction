<?php

use Botble\RealEstate\Http\Controllers\ConsultCustomFieldController;
use Botble\RealEstate\Http\Controllers\CustomFieldController;
use Illuminate\Support\Facades\Route;

// Consults (Leads)
Route::group(['prefix' => 'consults', 'as' => 'consult.'], function (): void {
    Route::resource('', 'ConsultController')
        ->parameters(['' => 'consult'])
        ->except(['create', 'store']);

    Route::group(['prefix' => 'custom-fields', 'as' => 'custom-fields.', 'permission' => 'consult.edit'], function (): void {
        Route::resource('', ConsultCustomFieldController::class)->parameters(['' => 'custom-field']);
    });
});

// Reviews
Route::group(['prefix' => 'reviews', 'as' => 'review.'], function (): void {
    Route::resource('', 'ReviewController')->parameters(['' => 'review'])->only(['index', 'destroy']);
});

// Custom Fields
Route::prefix('custom-fields')->name('real-estate.custom-fields.')->group(function (): void {
    Route::resource('', CustomFieldController::class)->parameters(['' => 'custom-field']);

    Route::get('info', [
        'as' => 'get-info',
        'uses' => 'CustomFieldController@getInfo',
        'permission' => false,
    ]);
});

