<?php

use Botble\RealEstate\Http\Controllers\Fronts\AccountLanguageAdvancedController;
use Illuminate\Support\Facades\Route;

Route::group([
    'controller' => AccountLanguageAdvancedController::class,
    'middleware' => ['web', 'core', 'account'],
    'prefix' => 'account',
    'as' => 'public.account.language-advanced.',
], function (): void {
    Route::post('language-advanced/save/{id}', ['as' => 'save', 'uses' => 'save'])->wherePrimaryKey();
});
