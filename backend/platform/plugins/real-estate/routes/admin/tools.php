<?php

use Botble\RealEstate\Http\Controllers\ImportProjectController;
use Botble\RealEstate\Http\Controllers\ImportPropertyController;
use Illuminate\Support\Facades\Route;

Route::prefix('tools/data-synchronize')->name('tools.data-synchronize.')->group(function (): void {
    // Export
    Route::prefix('export')->name('export.')->group(function (): void {
        Route::prefix('properties')->name('properties.')->group(function (): void {
            Route::get('/', [
                'as' => 'index',
                'uses' => 'ExportPropertyController@index',
                'permission' => 'property.export',
            ]);

            Route::post('/', [
                'as' => 'store',
                'uses' => 'ExportPropertyController@store',
                'permission' => 'property.export',
            ]);
        });

        Route::prefix('projects')->name('projects.')->group(function (): void {
            Route::get('/', [
                'as' => 'index',
                'uses' => 'ExportProjectController@index',
                'permission' => 'project.export',
            ]);

            Route::post('/', [
                'as' => 'store',
                'uses' => 'ExportProjectController@store',
                'permission' => 'project.export',
            ]);
        });
    });

    // Import
    Route::prefix('import')->name('import.')->group(function (): void {
        Route::group(['prefix' => 'properties', 'as' => 'properties.', 'permission' => 'property.import'], function (): void {
            Route::get('/', [ImportPropertyController::class, 'index'])->name('index');
            Route::post('/', [ImportPropertyController::class, 'import'])->name('store');
            Route::post('validate', [ImportPropertyController::class, 'validateData'])->name('validate');
            Route::post('download-example', [ImportPropertyController::class, 'downloadExample'])->name('download-example');
        });

        Route::group(['prefix' => 'projects', 'as' => 'projects.', 'permission' => 'project.import'], function (): void {
            Route::get('/', [ImportProjectController::class, 'index'])->name('index');
            Route::post('/', [ImportProjectController::class, 'import'])->name('store');
            Route::post('validate', [ImportProjectController::class, 'validateData'])->name('validate');
            Route::post('download-example', [ImportProjectController::class, 'downloadExample'])->name('download-example');
        });
    });
});

