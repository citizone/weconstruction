<?php

use Illuminate\Support\Facades\Route;

Route::group(['prefix' => 'settings', 'as' => 'real-estate.settings.'], function (): void {
    Route::get('frontend-pages', [
        'as' => 'frontend-pages',
        'uses' => 'Settings\FrontendPageController@index',
        'permission' => 'real-estate.settings',
    ]);

    Route::get('frontend-pages/services', [
        'as' => 'frontend-pages.services',
        'uses' => 'Settings\FrontendPageController@servicePages',
        'permission' => 'real-estate.settings',
    ]);

    Route::post('frontend-pages/services', [
        'as' => 'frontend-pages.services.store',
        'uses' => 'Settings\FrontendPageController@storeService',
        'permission' => 'real-estate.settings',
    ]);

    Route::post('frontend-pages', [
        'as' => 'frontend-pages.store',
        'uses' => 'Settings\FrontendPageController@store',
        'permission' => 'real-estate.settings',
    ]);

    Route::get('frontend-pages/{slug}/edit', [
        'as' => 'frontend-pages.edit',
        'uses' => 'Settings\FrontendPageController@edit',
        'permission' => 'real-estate.settings',
    ]);

    Route::put('frontend-pages/{slug}', [
        'as' => 'frontend-pages.update',
        'uses' => 'Settings\FrontendPageController@update',
        'permission' => 'real-estate.settings',
    ]);

    Route::delete('frontend-pages/{slug}', [
        'as' => 'frontend-pages.destroy',
        'uses' => 'Settings\FrontendPageController@destroy',
        'permission' => 'real-estate.settings',
    ]);

    Route::post('frontend-pages/{slug}/sections', [
        'as' => 'frontend-pages.sections.store',
        'uses' => 'Settings\FrontendPageController@storeSection',
        'permission' => 'real-estate.settings',
    ]);

    Route::put('frontend-pages/{slug}/sections/{section}', [
        'as' => 'frontend-pages.sections.update',
        'uses' => 'Settings\FrontendPageController@updateSection',
        'permission' => 'real-estate.settings',
    ])->whereNumber('section');

    Route::delete('frontend-pages/{slug}/sections/{section}', [
        'as' => 'frontend-pages.sections.destroy',
        'uses' => 'Settings\FrontendPageController@destroySection',
        'permission' => 'real-estate.settings',
    ])->whereNumber('section');

    Route::get('general', [
        'as' => 'general',
        'uses' => 'Settings\GeneralSettingController@edit',
    ]);

    Route::put('general', [
        'as' => 'general.update',
        'uses' => 'Settings\GeneralSettingController@update',
        'permission' => 'real-estate.settings.general',
    ]);

    Route::get('currencies', [
        'as' => 'currencies',
        'uses' => 'Settings\CurrencySettingController@edit',
    ]);

    Route::put('currencies', [
        'as' => 'currencies.update',
        'uses' => 'Settings\CurrencySettingController@update',
        'permission' => 'real-estate.settings.currencies',
    ]);

    Route::get('accounts', [
        'as' => 'accounts',
        'uses' => 'Settings\AccountSettingController@edit',
    ]);

    Route::put('accounts', [
        'as' => 'accounts.update',
        'uses' => 'Settings\AccountSettingController@update',
        'permission' => 'real-estate.settings.accounts',
    ]);

    Route::get('invoices', [
        'as' => 'invoices',
        'uses' => 'Settings\InvoiceSettingController@edit',
    ]);

    Route::put('invoices', [
        'as' => 'invoices.update',
        'uses' => 'Settings\InvoiceSettingController@update',
        'permission' => 'real-estate.settings.invoices',
    ]);

    Route::get('invoice-template', [
        'as' => 'invoice-template',
        'uses' => 'Settings\InvoiceTemplateSettingController@edit',
    ]);

    Route::put('invoice-template', [
        'as' => 'invoice-template.update',
        'uses' => 'Settings\InvoiceTemplateSettingController@update',
        'permission' => 'real-estate.settings.invoice-template',
    ]);

    Route::prefix('invoice-template')->name('invoice-template.')->group(function (): void {
        Route::post('reset', [
            'as' => 'reset',
            'uses' => 'Settings\InvoiceTemplateSettingController@reset',
            'permission' => 'invoice.index',
        ]);

        Route::get('preview', [
            'as' => 'preview',
            'uses' => 'Settings\InvoiceTemplateSettingController@preview',
            'permission' => 'invoice.index',
        ]);
    });

    Route::get('webhook', [
        'as' => 'webhook',
        'uses' => 'Settings\WebhookSettingController@edit',
    ]);

    Route::put('webhook', [
        'as' => 'webhook.update',
        'uses' => 'Settings\WebhookSettingController@update',
        'permission' => 'real-estate.settings.webhook',
    ]);

    Route::post('webhook/test', [
        'as' => 'webhook.test',
        'uses' => 'Settings\WebhookTestController@test',
        'permission' => 'real-estate.settings.webhook',
    ]);

    Route::get('frontend', [
        'as' => 'frontend',
        'uses' => 'Settings\FrontendSettingController@edit',
        'permission' => 'real-estate.settings',
    ]);

    Route::put('frontend', [
        'as' => 'frontend.update',
        'uses' => 'Settings\FrontendSettingController@update',
        'permission' => 'real-estate.settings',
    ]);

    Route::get('pages/{page?}', [
        'as' => 'pages',
        'uses' => 'Settings\PageSettingController@edit',
        'permission' => 'real-estate.settings',
    ]);

    Route::put('pages/{page}', [
        'as' => 'pages.update',
        'uses' => 'Settings\PageSettingController@update',
        'permission' => 'real-estate.settings',
    ]);

    Route::post('frontend/sync-media', [
        'as' => 'frontend.sync-media',
        'uses' => 'Settings\FrontendSettingController@syncMedia',
        'permission' => 'real-estate.settings',
    ]);

    Route::post('frontend/clear-cache', [
        'as' => 'frontend.clear-cache',
        'uses' => 'Settings\FrontendSettingController@clearCache',
        'permission' => 'real-estate.settings',
    ]);

    Route::post('frontend/purge-and-warmup', [
        'as' => 'frontend.purge-and-warmup',
        'uses' => 'Settings\FrontendSettingController@purgeAndWarmup',
        'permission' => 'real-estate.settings',
    ]);

    Route::post('frontend/refresh-all', [
        'as' => 'frontend.refresh-all',
        'uses' => 'Settings\FrontendSettingController@refreshAll',
        'permission' => 'real-estate.settings',
    ]);

    Route::get('seo', [
        'as' => 'seo',
        'uses' => 'Settings\SeoSettingController@edit',
        'permission' => 'real-estate.settings',
    ]);

    Route::put('seo', [
        'as' => 'seo.update',
        'uses' => 'Settings\SeoSettingController@update',
        'permission' => 'real-estate.settings',
    ]);

    Route::get('navigation', [
        'as' => 'navigation',
        'uses' => 'Settings\NavigationSettingController@edit',
        'permission' => 'real-estate.settings',
    ]);

    Route::put('navigation', [
        'as' => 'navigation.update',
        'uses' => 'Settings\NavigationSettingController@update',
        'permission' => 'real-estate.settings',
    ]);

    Route::get('cost-estimation', [
        'as' => 'cost-estimation',
        'uses' => 'Settings\CostEstimationSettingController@edit',
        'permission' => 'real-estate.settings',
    ]);

    Route::put('cost-estimation', [
        'as' => 'cost-estimation.update',
        'uses' => 'Settings\CostEstimationSettingController@update',
        'permission' => 'real-estate.settings',
    ]);

    Route::get('quotation', [
        'as' => 'quotation',
        'uses' => 'Settings\QuotationSettingController@edit',
        'permission' => 'real-estate.settings',
    ]);

    Route::put('quotation', [
        'as' => 'quotation.update',
        'uses' => 'Settings\QuotationSettingController@update',
        'permission' => 'real-estate.settings',
    ]);

    Route::get('quotation-interior', [
        'as' => 'quotation-interior',
        'uses' => 'Settings\QuotationInteriorSettingController@edit',
        'permission' => 'real-estate.settings',
    ]);

    Route::put('quotation-interior', [
        'as' => 'quotation-interior.update',
        'uses' => 'Settings\QuotationInteriorSettingController@update',
        'permission' => 'real-estate.settings',
    ]);

    Route::get('redirects', [
        'as' => 'redirects.index',
        'uses' => 'Settings\RedirectController@index',
        'permission' => 'real-estate.settings',
    ]);

    Route::post('redirects', [
        'as' => 'redirects.store',
        'uses' => 'Settings\RedirectController@store',
        'permission' => 'real-estate.settings',
    ]);

    Route::put('redirects/{redirect}', [
        'as' => 'redirects.update',
        'uses' => 'Settings\RedirectController@update',
        'permission' => 'real-estate.settings',
    ])->whereNumber('redirect');

    Route::post('redirects/{redirect}/toggle', [
        'as' => 'redirects.toggle',
        'uses' => 'Settings\RedirectController@toggle',
        'permission' => 'real-estate.settings',
    ])->whereNumber('redirect');

    Route::delete('redirects/{redirect}', [
        'as' => 'redirects.destroy',
        'uses' => 'Settings\RedirectController@destroy',
        'permission' => 'real-estate.settings',
    ])->whereNumber('redirect');
});
