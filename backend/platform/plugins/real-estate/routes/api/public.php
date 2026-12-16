<?php

use Illuminate\Support\Facades\Route;

// 1. Properties
Route::get('properties', 'PropertyController@index');
Route::get('properties/search', 'PropertyController@getSearch');
Route::get('properties/filters', 'PropertyController@getFilters');
Route::get('properties/{slug}', 'PropertyController@findBySlug');
Route::get('properties/id/{id}', 'PropertyController@show')->where('id', '[0-9]+');
Route::post('properties', 'PropertyController@store');
Route::put('properties/{id}', 'PropertyController@update')->where('id', '[0-9]+');
Route::delete('properties/{id}', 'PropertyController@destroy')->where('id', '[0-9]+');
Route::post('properties/{id}/approve', 'PropertyController@approve')->where('id', '[0-9]+');
Route::post('properties/{id}/reject', 'PropertyController@reject')->where('id', '[0-9]+');
Route::post('properties/{id}/duplicate', 'PropertyController@duplicate')->where('id', '[0-9]+');

// 2. Projects
Route::get('projects', 'ProjectController@index');
Route::get('projects/search', 'ProjectController@getSearch');
Route::get('projects/filters', 'ProjectController@getFilters');
Route::get('projects/{slug}/properties', 'ProjectController@getProperties');
Route::get('projects/{slug}', 'ProjectController@findBySlug');
Route::get('projects/id/{id}', 'ProjectController@show')->where('id', '[0-9]+');
Route::get('projects/id/{id}/properties', 'ProjectController@getProperties')->where('id', '[0-9]+');
Route::post('projects', 'ProjectController@store');
Route::put('projects/{id}', 'ProjectController@update')->where('id', '[0-9]+');
Route::delete('projects/{id}', 'ProjectController@destroy')->where('id', '[0-9]+');

// 3. Categories
Route::get('categories', 'CategoryController@index');
Route::get('categories/filters', 'CategoryController@getFilters');
Route::get('categories/{slug}/properties', 'CategoryController@getProperties');
Route::get('categories/{slug}', 'CategoryController@findBySlug');
Route::get('categories/id/{id}', 'CategoryController@show')->where('id', '[0-9]+');
Route::get('categories/id/{id}/properties', 'CategoryController@getProperties')->where('id', '[0-9]+');
Route::post('categories', 'CategoryController@store');
Route::put('categories/{id}', 'CategoryController@update')->where('id', '[0-9]+');
Route::delete('categories/{id}', 'CategoryController@destroy')->where('id', '[0-9]+');
Route::put('categories/update-tree', 'CategoryController@updateTree');

// 4. Features
Route::get('features', 'FeatureController@index');
Route::get('features/all', 'FeatureController@all');
Route::get('features/{id}', 'FeatureController@show')->where('id', '[0-9]+');
Route::post('features', 'FeatureController@store');
Route::put('features/{id}', 'FeatureController@update')->where('id', '[0-9]+');
Route::delete('features/{id}', 'FeatureController@destroy')->where('id', '[0-9]+');

// 5. Facilities
Route::get('facilities', 'FacilityController@index');
Route::get('facilities/all', 'FacilityController@all');
Route::get('facilities/{id}', 'FacilityController@show')->where('id', '[0-9]+');
Route::post('facilities', 'FacilityController@store');
Route::put('facilities/{id}', 'FacilityController@update')->where('id', '[0-9]+');
Route::delete('facilities/{id}', 'FacilityController@destroy')->where('id', '[0-9]+');

// 6. Investors
Route::get('investors', 'InvestorController@index');
Route::get('investors/{id}', 'InvestorController@show');
Route::get('investors/{id}/projects', 'InvestorController@getProjects');
Route::post('investors', 'InvestorController@store');
Route::put('investors/{id}', 'InvestorController@update')->where('id', '[0-9]+');
Route::delete('investors/{id}', 'InvestorController@destroy')->where('id', '[0-9]+');

// 7. Packages
Route::get('packages', 'Account\PackageController@index');
Route::get('packages/{id}', 'Account\PackageController@show')->where('id', '[0-9]+');
Route::post('packages', 'Account\PackageController@store');
Route::put('packages/{id}', 'Account\PackageController@update')->where('id', '[0-9]+');
Route::delete('packages/{id}', 'Account\PackageController@destroy')->where('id', '[0-9]+');

// 8. Coupons
Route::get('coupons', 'CouponController@index');
Route::get('coupons/{id}', 'CouponController@show')->where('id', '[0-9]+');
Route::post('coupons', 'CouponController@store');
Route::put('coupons/{id}', 'CouponController@update')->where('id', '[0-9]+');
Route::delete('coupons/{id}', 'CouponController@destroy')->where('id', '[0-9]+');
Route::post('coupons/generate', 'CouponController@generateCouponCode');
Route::post('coupons/apply', 'CouponController@apply');

// 9. Custom Fields
Route::get('custom-fields', 'CustomFieldController@index');
Route::get('custom-fields/info', 'CustomFieldController@getInfo');
Route::post('custom-fields', 'CustomFieldController@store');
Route::get('custom-fields/{id}', 'CustomFieldController@show')->where('id', '[0-9]+');
Route::put('custom-fields/{id}', 'CustomFieldController@update')->where('id', '[0-9]+');
Route::delete('custom-fields/{id}', 'CustomFieldController@destroy')->where('id', '[0-9]+');

// 10. Agents/Accounts (Public & Admin Management)
Route::get('agents', 'AccountController@index');
Route::get('agents/{id}', 'AccountController@show')->where('id', '[0-9]+');
Route::get('agents/{id}/properties', 'AccountController@getProperties')->where('id', '[0-9]+');
Route::get('agents/{id}/projects', 'AccountController@getProjects')->where('id', '[0-9]+');
Route::post('accounts', 'AccountController@store');
Route::put('accounts/{id}', 'AccountController@update')->where('id', '[0-9]+');
Route::delete('accounts/{id}', 'AccountController@destroy')->where('id', '[0-9]+');
Route::post('accounts/{id}/credits', 'AccountController@addCredits')->where('id', '[0-9]+');
Route::post('accounts/{id}/verify-email', 'AccountController@verifyEmail')->where('id', '[0-9]+');
Route::put('accounts/{id}/verify', 'AccountController@verify')->where('id', '[0-9]+');
Route::put('accounts/{id}/unverify', 'AccountController@unverify')->where('id', '[0-9]+');

// 11. Unverified Accounts Moderation
Route::get('unverified-accounts', 'UnverifiedAccountController@index');
Route::get('unverified-accounts/{id}', 'UnverifiedAccountController@show')->where('id', '[0-9]+');
Route::post('unverified-accounts/{id}/approve', 'UnverifiedAccountController@approve')->where('id', '[0-9]+');
Route::post('unverified-accounts/{id}/reject', 'UnverifiedAccountController@reject')->where('id', '[0-9]+');

// 12. Reviews
Route::get('properties/{property_id}/reviews', 'ReviewController@index');
Route::get('reviews', 'ReviewController@all');
Route::get('reviews/{id}', 'ReviewController@show')->where('id', '[0-9]+');
Route::post('reviews', 'ReviewController@store');

// 13. Consultation (Leads CRM)
Route::post('consults', 'ConsultController@store');
Route::post('consult', 'ConsultController@store');
Route::get('consults/custom-fields', 'ConsultController@getCustomFields');
Route::get('consults', 'ConsultController@index');
Route::get('consults/{id}', 'ConsultController@show')->where('id', '[0-9]+');
Route::put('consults/{id}', 'ConsultController@update')->where('id', '[0-9]+');
Route::delete('consults/{id}', 'ConsultController@destroy')->where('id', '[0-9]+');
Route::post('consults/custom-fields', 'ConsultController@storeCustomField');
Route::put('consults/custom-fields/{id}', 'ConsultController@updateCustomField')->where('id', '[0-9]+');
Route::delete('consults/custom-fields/{id}', 'ConsultController@destroyCustomField')->where('id', '[0-9]+');

// 14. Home feed & Frontend Pages CMS APIs
Route::get('home', 'HomeController@index');
Route::get('frontend-pages', 'FrontendPageApiController@index');
Route::get('frontend-pages/{slug}', 'FrontendPageApiController@show')->where('slug', '[a-z0-9-]+');
Route::get('frontend-pages/{slug}/sections/{key}', 'FrontendPageApiController@getSection')->where('slug', '[a-z0-9-]+');

// 15. Dedicated RESTful APIs for Frontend Pages
Route::get('pages', 'PageApiController@index');
Route::prefix('pages')->group(function (): void {
    Route::get('home', 'PageApiController@home');
    Route::get('about', 'PageApiController@about');
    Route::get('services', 'PageApiController@services');
    Route::get('services/{slug}', 'PageApiController@serviceDetail');
    Route::get('projects', 'PageApiController@projects');
    Route::get('projects/{slugOrId}', 'PageApiController@projectDetail');
    Route::get('models', 'PageApiController@models');
    Route::get('models/{slugOrId}', 'PageApiController@modelDetail');
    Route::get('pricing', 'PageApiController@pricing');
    Route::post('pricing/calculate', 'SettingController@calculateCostEstimation');
    Route::get('process', 'PageApiController@process');
    Route::get('blogs', 'PageApiController@blogs');
    Route::get('blogs/{slugOrId}', 'PageApiController@blogDetail');
    Route::get('contact', 'PageApiController@contact');
    Route::post('contact', 'PageApiController@submitContact');
    Route::get('general', 'PageApiController@general');
    Route::get('analytics', 'PageApiController@analytics');
    Route::get('{slug}', 'PageApiController@show')->where('slug', '[a-z0-9-]+');
    Route::put('{page}', 'PageApiController@update');
    Route::post('{page}', 'PageApiController@update');
});

// 16. Finance & Reports
Route::get('invoices', 'InvoiceController@index');
Route::get('invoices/{id}', 'InvoiceController@show')->where('id', '[0-9]+');
Route::get('invoices/{id}/generate', 'InvoiceController@generate')->where('id', '[0-9]+');
Route::delete('invoices/{id}', 'InvoiceController@destroy')->where('id', '[0-9]+');
Route::get('transactions', 'TransactionController@index');
Route::get('reports', 'ReportController@index');

// 17. App boot config & Settings
Route::get('settings', 'SettingController@index');
Route::get('settings/ui', 'SettingController@ui');
Route::get('settings/estimate-barem', 'FrontendPageApiController@estimateBarem');
Route::put('settings', 'SettingController@update');
Route::post('settings', 'SettingController@update');
Route::put('settings/ui', 'SettingController@update');
Route::post('settings/ui', 'SettingController@update');
Route::get('cost-estimation', 'SettingController@costEstimation');
Route::post('cost-estimation/calculate', 'SettingController@calculateCostEstimation');
Route::get('settings/cost-estimation', 'SettingController@costEstimation');
Route::post('settings/cost-estimation/calculate', 'SettingController@calculateCostEstimation');
Route::get('quotation', 'SettingController@quotation');
Route::post('quotation/calculate', 'SettingController@calculateQuotation');
Route::get('settings/quotation', 'SettingController@quotation');
Route::post('settings/quotation/calculate', 'SettingController@calculateQuotation');
Route::get('quotation-interior', 'SettingController@quotationInterior');
Route::post('quotation-interior/calculate', 'SettingController@calculateQuotationInterior');
Route::get('settings/quotation-interior', 'SettingController@quotationInterior');
Route::post('settings/quotation-interior/calculate', 'SettingController@calculateQuotationInterior');

Route::get('settings/pages/{page}', 'SettingController@getPageSetting');
Route::put('settings/pages/{page}', 'SettingController@updatePageSetting');
Route::post('settings/pages/{page}', 'SettingController@updatePageSetting');
Route::get('settings/general', 'SettingController@getGeneralSetting');
Route::put('settings/general', 'SettingController@updateGeneralSetting');
Route::get('settings/analytics', 'SettingController@getAnalyticsSetting');
Route::put('settings/analytics', 'SettingController@updateAnalyticsSetting');
Route::post('settings/analytics', 'SettingController@updateAnalyticsSetting');
Route::get('settings/currencies', 'SettingController@getCurrencySetting');
Route::put('settings/currencies', 'SettingController@updateCurrencySetting');
Route::get('settings/accounts', 'SettingController@getAccountSetting');
Route::put('settings/accounts', 'SettingController@updateAccountSetting');
Route::get('settings/invoices', 'SettingController@getInvoiceSetting');
Route::put('settings/invoices', 'SettingController@updateInvoiceSetting');
Route::get('settings/invoice-template', 'SettingController@getInvoiceTemplate');
Route::put('settings/invoice-template', 'SettingController@updateInvoiceTemplate');
Route::post('settings/invoice-template/reset', 'SettingController@resetInvoiceTemplate');
Route::get('settings/invoice-template/preview', 'SettingController@previewInvoiceTemplate');
Route::get('settings/webhook', 'SettingController@getWebhookSetting');
Route::put('settings/webhook', 'SettingController@updateWebhookSetting');
Route::post('settings/webhook/test', 'SettingController@testWebhook');
Route::get('settings/frontend', 'SettingController@getFrontendSetting');
Route::put('settings/frontend', 'SettingController@updateFrontendSetting');
Route::post('settings/frontend/sync-media', 'SettingController@syncMedia');
Route::get('settings/seo', 'SettingController@getSeoSetting');
Route::put('settings/seo', 'SettingController@updateSeoSetting');
Route::get('settings/navigation', 'SettingController@getNavigationSetting');
Route::put('settings/navigation', 'SettingController@updateNavigationSetting');

// 18. Tools (Data Synchronization: Import / Export)
Route::prefix('tools')->group(function (): void {
    Route::get('export/properties', 'ToolController@exportProperties');
    Route::post('export/properties', 'ToolController@exportProperties');
    Route::get('export/projects', 'ToolController@exportProjects');
    Route::post('export/projects', 'ToolController@exportProjects');
    Route::get('import/properties/download-example', 'ToolController@downloadExampleProperties');
    Route::post('import/properties/validate', 'ToolController@validateImportProperties');
    Route::post('import/properties', 'ToolController@importProperties');
    Route::get('import/projects/download-example', 'ToolController@downloadExampleProjects');
    Route::post('import/projects/validate', 'ToolController@validateImportProjects');
    Route::post('import/projects', 'ToolController@importProjects');
});

// 19. Currencies
Route::get('currencies', 'CurrencyController@index');

// 20. Locations
Route::get('cities', 'LocationController@cities');
Route::get('states', 'LocationController@states');

// 21. CMS-managed redirects (Nuxt middleware)
Route::get('redirects', 'RedirectController@index');
