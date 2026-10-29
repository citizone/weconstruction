<?php

use Botble\RealEstate\Http\Controllers\InvoiceController;
use Illuminate\Support\Facades\Route;

// Invoices
Route::group(['prefix' => 'invoices', 'as' => 'invoices.'], function (): void {
    Route::resource('', 'InvoiceController')->parameters(['' => 'invoice'])->except(['edit', 'update']);
    Route::get('{id}', [InvoiceController::class, 'show'])
        ->name('show')
        ->wherePrimaryKey();
    Route::get('{id}/generate', [InvoiceController::class, 'generate'])
        ->name('generate')
        ->wherePrimaryKey();
});

// Reports
Route::group(['prefix' => 'reports', 'as' => 'reports.'], function (): void {
    Route::get('/', [
        'as' => 'index',
        'uses' => 'ReportController@index',
        'permission' => 'reports.index',
    ]);
});

