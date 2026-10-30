<?php

use Botble\Base\Facades\BaseHelper;
use Illuminate\Support\Facades\Route;

// Tắt hoàn toàn frontend Botble - chuyển hướng truy cập web trực tiếp vào Admin Panel
if (! empty(BaseHelper::getAdminPrefix())) {
    Route::get('/', function () {
        return redirect('/' . BaseHelper::getAdminPrefix());
    });
}

// Swagger / OpenAPI documentation routes
Route::get('api/documentation', function () {
    return file_get_contents(public_path('api-docs/index.html'));
});
Route::get('api-docs', function () {
    return file_get_contents(public_path('api-docs/index.html'));
});
Route::get('swagger', function () {
    return file_get_contents(public_path('api-docs/index.html'));
});

if (is_plugin_active('location')) {
    Route::middleware(['web', 'core'])->group(function (): void {
        Route::get('ajax/states-by-country', [\Botble\Location\Http\Controllers\StateController::class, 'ajaxGetStates'])
            ->name('ajax.states-by-country');
        Route::get('ajax/cities-by-state', [\Botble\Location\Http\Controllers\CityController::class, 'ajaxGetCities'])
            ->name('ajax.cities-by-state');
    });
}

\Botble\Base\Facades\AdminHelper::registerRoutes(function (): void {
    Route::group(['prefix' => 'settings/frontend', 'as' => 'settings.frontend'], function (): void {
        Route::get('/', [\App\Http\Controllers\Admin\FrontendSettingController::class, 'edit'])->name('');
        Route::put('/', [\App\Http\Controllers\Admin\FrontendSettingController::class, 'update'])->name('.update');
    });
});

