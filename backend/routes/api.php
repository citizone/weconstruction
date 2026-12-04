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
    return response('', 204, [
        'Access-Control-Allow-Origin'      => '*',
        'Access-Control-Allow-Methods'     => 'GET, POST, PUT, DELETE, PATCH, OPTIONS',
        'Access-Control-Allow-Headers'     => '*',
        'Access-Control-Expose-Headers'    => '*',
        'Access-Control-Max-Age'           => '86400',
    ]);
})->where('any', '.*');

Route::prefix('v1')->group(function () {

    // 1. DỰ ÁN & BẤT ĐỘNG SẢN / CÔNG TRÌNH XÂY DỰNG (Real Estate & Construction)
    Route::prefix('properties')->group(function () {
        Route::get('/', [RealEstateApiController::class, 'getProperties'])->name('api.properties.index');
        Route::get('filters', [RealEstateApiController::class, 'getFilters'])->name('api.properties.filters');
        Route::get('{idOrSlug}', [RealEstateApiController::class, 'getProperty'])->name('api.properties.show');
        Route::get('{idOrSlug}/reviews', [RealEstateApiController::class, 'getReviews'])->name('api.properties.reviews');
        Route::post('{idOrSlug}/reviews', [RealEstateApiController::class, 'submitReview'])->name('api.properties.reviews.store');
    });

    Route::prefix('projects')->group(function () {
        Route::get('/', [RealEstateApiController::class, 'getProjects'])->name('api.projects.index');
        Route::get('{idOrSlug}', [RealEstateApiController::class, 'getProject'])->name('api.projects.show');
        Route::get('{idOrSlug}/properties', [RealEstateApiController::class, 'getProjectProperties'])->name('api.projects.properties');
    });

    // Design-section endpoints for the Nuxt service pages. These MUST NOT use
    // the plain 'projects'/'categories' URIs: the real-estate plugin registers
    // its own API routes for those URIs later and shadows these routes, which
    // silently drops the category/style filters and pagination metadata.
    Route::prefix('frontend')->group(function () {
        Route::get('projects', [RealEstateApiController::class, 'getProjects'])->name('api.frontend.projects.index');
        Route::get('categories', [RealEstateApiController::class, 'getCategories'])->name('api.frontend.categories.index');
    });

    Route::prefix('categories')->group(function () {
        Route::get('/', [RealEstateApiController::class, 'getCategories'])->name('api.categories.index');
        Route::get('{idOrSlug}/properties', [RealEstateApiController::class, 'getCategoryProperties'])->name('api.categories.properties');
    });

    Route::get('features', [RealEstateApiController::class, 'getFeatures'])->name('api.features.index');
    Route::get('styles', [RealEstateApiController::class, 'getStyles'])->name('api.styles.index');
    Route::get('facilities', [RealEstateApiController::class, 'getFacilities'])->name('api.facilities.index');
    Route::get('investors', [RealEstateApiController::class, 'getInvestors'])->name('api.investors.index');
    Route::get('locations', [RealEstateApiController::class, 'getLocations'])->name('api.locations.index');
    Route::get('cities', [RealEstateApiController::class, 'getLocations'])->name('api.cities.index');

    Route::prefix('agents')->group(function () {
        Route::get('/', [RealEstateApiController::class, 'getAgents'])->name('api.agents.index');
        Route::get('{id}', [RealEstateApiController::class, 'getAgent'])->name('api.agents.show');
    });

    Route::prefix('reviews')->group(function () {
        Route::post('/', [RealEstateApiController::class, 'submitReview'])->name('api.reviews.store');
    });

    // 2. TIN TỨC & BÀI VIẾT (Blog / News)
    Route::prefix('posts')->group(function () {
        Route::get('/', [BlogApiController::class, 'getPosts'])->name('api.posts.index');
        Route::get('{idOrSlug}', [BlogApiController::class, 'getPost'])->name('api.posts.show');
    });
    Route::get('post-categories', [BlogApiController::class, 'getCategories'])->name('api.post-categories.index');
    Route::get('tags', [BlogApiController::class, 'getTags'])->name('api.tags.index');

    // 3. NỘI DUNG, TRANG & GIAO DIỆN (Content & System Info)
    Route::prefix('pages')->group(function () {
        Route::get('home', [\Botble\RealEstate\Http\Controllers\API\PageApiController::class, 'home'])->name('api.pages.home');
        Route::get('about', [\Botble\RealEstate\Http\Controllers\API\PageApiController::class, 'about'])->name('api.pages.about');
        Route::get('services', [\Botble\RealEstate\Http\Controllers\API\PageApiController::class, 'services'])->name('api.pages.services');
        Route::get('services/{slug}', [\Botble\RealEstate\Http\Controllers\API\PageApiController::class, 'serviceDetail'])->name('api.pages.services.show');
        Route::get('models', [\Botble\RealEstate\Http\Controllers\API\PageApiController::class, 'models'])->name('api.pages.models');
        Route::get('models/{slugOrId}', [\Botble\RealEstate\Http\Controllers\API\PageApiController::class, 'modelDetail'])->name('api.pages.models.show');
        Route::get('pricing', [\Botble\RealEstate\Http\Controllers\API\PageApiController::class, 'pricing'])->name('api.pages.pricing');
        Route::post('pricing/calculate', [\Botble\RealEstate\Http\Controllers\API\SettingController::class, 'calculateCostEstimation'])->name('api.pages.pricing.calculate');
        Route::get('blogs', [\Botble\RealEstate\Http\Controllers\API\PageApiController::class, 'blogs'])->name('api.pages.blogs');
        Route::get('blogs/{slugOrId}', [\Botble\RealEstate\Http\Controllers\API\PageApiController::class, 'blogDetail'])->name('api.pages.blogs.show');
        Route::get('contact', [\Botble\RealEstate\Http\Controllers\API\PageApiController::class, 'contact'])->name('api.pages.contact');
        Route::get('general', [\Botble\RealEstate\Http\Controllers\API\PageApiController::class, 'general'])->name('api.pages.general');
        Route::get('analytics', [\Botble\RealEstate\Http\Controllers\API\PageApiController::class, 'analytics'])->name('api.pages.analytics');
    });

    Route::get('pages', [ContentApiController::class, 'getPages'])->name('api.pages.index');
    Route::get('pages/{slug}', [ContentApiController::class, 'getPage'])->name('api.pages.show');
    Route::get('menus', [ContentApiController::class, 'getMenus'])->name('api.menus.index');
    Route::get('sliders', [ContentApiController::class, 'getSliders'])->name('api.sliders.index');
    Route::get('testimonials', [ContentApiController::class, 'getTestimonials'])->name('api.testimonials.index');
    Route::get('settings', [\Botble\RealEstate\Http\Controllers\API\SettingController::class, 'index'])->name('api.settings.index');
    Route::get('settings/analytics', [\Botble\RealEstate\Http\Controllers\API\SettingController::class, 'getAnalyticsSetting'])->name('api.settings.analytics');
    Route::put('settings/analytics', [\Botble\RealEstate\Http\Controllers\API\SettingController::class, 'updateAnalyticsSetting'])->name('api.settings.analytics.update');
    Route::post('settings/analytics', [\Botble\RealEstate\Http\Controllers\API\SettingController::class, 'updateAnalyticsSetting'])->name('api.settings.analytics.store');
    Route::get('frontend-config', [\Botble\RealEstate\Http\Controllers\API\SettingController::class, 'index'])->name('api.frontend.config');
    Route::get('frontend/config', [\Botble\RealEstate\Http\Controllers\API\SettingController::class, 'index'])->name('api.frontend.config_nested');

    // 4. TIẾP NHẬN TƯ VẤN & LIÊN HỆ TỪ KHÁCH HÀNG (Inquiry Submissions)
    Route::post('contacts', [ContentApiController::class, 'submitContact'])->name('api.contacts.store');
    Route::post('consult', [ContentApiController::class, 'submitConsult'])->name('api.consult.store');
});
