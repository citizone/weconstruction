<?php

use App\Http\Controllers\Api\BlogApiController;
use App\Http\Controllers\Api\ContentApiController;
use App\Http\Controllers\Api\RealEstateApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| WE Construction RESTful API Routes
|--------------------------------------------------------------------------
| Cung cấp dữ liệu chuẩn JSON cho Frontend Nuxt 3 (C:\wamp64\www\weconstruction\frontend)
| Không dùng giao diện Blade của Laravel Botble (Headless CMS Mode)
*/

// CORS Preflight Options Fallback
Route::options('{any}', function () {
    return response()->json([], 200, [
        'Access-Control-Allow-Origin'  => '*',
        'Access-Control-Allow-Methods' => 'GET, POST, PUT, DELETE, OPTIONS',
        'Access-Control-Allow-Headers' => 'Content-Type, Authorization, X-Requested-With, Accept',
    ]);
})->where('any', '.*');

Route::prefix('v1')->group(function () {

    // 1. DỰ ÁN & BẤT ĐỘNG SẢN / CÔNG TRÌNH XÂY DỰNG (Real Estate & Construction)
    Route::prefix('properties')->group(function () {
        Route::get('/', [RealEstateApiController::class, 'getProperties'])->name('api.properties.index');
        Route::get('{idOrSlug}', [RealEstateApiController::class, 'getProperty'])->name('api.properties.show');
    });

    Route::prefix('projects')->group(function () {
        Route::get('/', [RealEstateApiController::class, 'getProjects'])->name('api.projects.index');
        Route::get('{idOrSlug}', [RealEstateApiController::class, 'getProject'])->name('api.projects.show');
    });

    Route::get('categories', [RealEstateApiController::class, 'getCategories'])->name('api.categories.index');
    Route::get('features', [RealEstateApiController::class, 'getFeatures'])->name('api.features.index');
    Route::get('facilities', [RealEstateApiController::class, 'getFacilities'])->name('api.facilities.index');
    Route::get('investors', [RealEstateApiController::class, 'getInvestors'])->name('api.investors.index');

    // 2. TIN TỨC & BÀI VIẾT (Blog / News)
    Route::prefix('posts')->group(function () {
        Route::get('/', [BlogApiController::class, 'getPosts'])->name('api.posts.index');
        Route::get('{idOrSlug}', [BlogApiController::class, 'getPost'])->name('api.posts.show');
    });
    Route::get('post-categories', [BlogApiController::class, 'getCategories'])->name('api.post-categories.index');
    Route::get('tags', [BlogApiController::class, 'getTags'])->name('api.tags.index');

    // 3. NỘI DUNG, TRANG & GIAO DIỆN (Content & System Info)
    Route::get('pages', [ContentApiController::class, 'getPages'])->name('api.pages.index');
    Route::get('pages/{slug}', [ContentApiController::class, 'getPage'])->name('api.pages.show');
    Route::get('menus', [ContentApiController::class, 'getMenus'])->name('api.menus.index');
    Route::get('sliders', [ContentApiController::class, 'getSliders'])->name('api.sliders.index');
    Route::get('settings', [ContentApiController::class, 'getSettings'])->name('api.settings.index');
    Route::get('frontend-config', [ContentApiController::class, 'getSettings'])->name('api.frontend.config');
    Route::get('frontend/config', [ContentApiController::class, 'getSettings'])->name('api.frontend.config_nested');

    // 4. TIẾP NHẬN TƯ VẤN & LIÊN HỆ TỪ KHÁCH HÀNG (Inquiry Submissions)
    Route::post('contacts', [ContentApiController::class, 'submitContact'])->name('api.contacts.store');
    Route::post('consult', [ContentApiController::class, 'submitConsult'])->name('api.consult.store');
});
