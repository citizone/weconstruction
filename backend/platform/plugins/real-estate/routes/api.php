<?php

use Illuminate\Support\Facades\Route;

Route::group([
    'middleware' => 'api',
    'prefix' => 'api/v1',
    'namespace' => 'Botble\RealEstate\Http\Controllers\API',
], function (): void {
    // 1. Public catalogue & data endpoints
    require __DIR__ . '/api/public.php';

    // 2. Public auth endpoints
    require __DIR__ . '/api/auth.php';

    // 3. Authenticated actions & Agent portal (auth:sanctum)
    Route::group(['middleware' => ['auth:sanctum']], function (): void {
        require __DIR__ . '/api/account.php';
    });
});

// 4. Session-backed WebView endpoints (payments & signed PDFs)
Route::group([
    'middleware' => ['web', 'core'],
    'prefix' => 'api/v1',
    'namespace' => 'Botble\RealEstate\Http\Controllers\API',
], function (): void {
    require __DIR__ . '/api/webviews.php';
});
