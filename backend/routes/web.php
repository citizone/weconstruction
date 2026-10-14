<?php

use Botble\Base\Facades\BaseHelper;
use Illuminate\Support\Facades\Route;

// Tắt hoàn toàn frontend Botble - chuyển hướng truy cập web trực tiếp vào Admin Panel
if (! empty(BaseHelper::getAdminPrefix())) {
    Route::get('/', function () {
        return redirect('/' . BaseHelper::getAdminPrefix());
    });
}

Route::middleware(['web', 'core'])->group(function (): void {
    Route::get('ajax/states-by-country', [\Botble\Location\Http\Controllers\StateController::class, 'ajaxGetStates'])
        ->name('ajax.states-by-country');
    Route::get('ajax/cities-by-state', [\Botble\Location\Http\Controllers\CityController::class, 'ajaxGetCities'])
        ->name('ajax.cities-by-state');
});
