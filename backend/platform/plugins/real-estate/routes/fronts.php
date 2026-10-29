<?php

use Botble\Theme\Facades\Theme;
use Illuminate\Support\Facades\Route;

if (defined('THEME_MODULE_SCREEN_NAME')) {
    Route::group(['namespace' => 'Botble\RealEstate\Http\Controllers\Fronts'], function (): void {
        Theme::registerRoutes(function (): void {
            // 1. Theme public catalog & interaction routes
            require __DIR__ . '/fronts/public.php';

            // 2. Front guest auth routes
            require __DIR__ . '/fronts/auth.php';
        });

        // 3. Front authenticated account portal
        require __DIR__ . '/fronts/account.php';
    });
}
