<?php

use Botble\Base\Http\Middleware\RequiresJsonRequestMiddleware;
use Botble\RealEstate\Facades\RealEstateHelper;
use Botble\RealEstate\Http\Controllers\Fronts\ReviewController;
use Botble\RealEstate\Models\Account;
use Botble\RealEstate\Models\Project;
use Botble\RealEstate\Models\Property;
use Botble\Slug\Facades\SlugHelper;
use Illuminate\Support\Facades\Route;

$projectsPrefix = SlugHelper::getPrefix(Project::class, 'projects') ?: 'projects';
$propertiesPrefix = SlugHelper::getPrefix(Property::class, 'properties') ?: 'properties';

Route::match(theme_option('projects_list_page_id') ? ['POST'] : ['POST', 'GET'], $projectsPrefix, 'PublicController@getProjects')
    ->name('public.projects');

Route::match(theme_option('properties_list_page_id') ? ['POST'] : ['POST', 'GET'], $propertiesPrefix, 'PublicController@getProperties')
    ->name('public.properties');

if (is_plugin_active('location')) {
    Route::match(['POST', 'GET'], RealEstateHelper::getPageSlug('projects_city') . '/{slug}', 'PublicController@getProjectsByCity')
        ->name('public.projects-by-city');

    Route::match(['POST', 'GET'], RealEstateHelper::getPageSlug('properties_city') . '/{slug}', 'PublicController@getPropertiesByCity')
        ->name('public.properties-by-city');

    Route::match(['POST', 'GET'], RealEstateHelper::getPageSlug('projects_state') . '/{slug}', 'PublicController@getProjectsByState')
        ->name('public.projects-by-state');

    Route::match(['POST', 'GET'], RealEstateHelper::getPageSlug('properties_state') . '/{slug}', 'PublicController@getPropertiesByState')
        ->name('public.properties-by-state');
}

if (! RealEstateHelper::isDisabledPublicProfile()) {
    Route::get(SlugHelper::getPrefix(Account::class, 'agents') ?: 'agents', 'PublicController@getAgents')
        ->name('public.agents');
}

Route::post('send-consult', 'PublicController@postSendConsult')
    ->name('public.send.consult');

Route::get('currency/switch/{code?}', [
    'as' => 'public.change-currency',
    'uses' => 'PublicController@changeCurrency',
]);

Route::post('ajax/review/{slug}', [ReviewController::class, 'store'])
    ->middleware(['account', RequiresJsonRequestMiddleware::class])
    ->name('public.ajax.review.store');

Route::get('ajax/review/{slug}', [ReviewController::class, 'index'])
    ->middleware(RequiresJsonRequestMiddleware::class)
    ->name('public.ajax.review.index');

