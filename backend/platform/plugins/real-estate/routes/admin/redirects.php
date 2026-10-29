<?php

use Illuminate\Support\Facades\Route;

// Redirects legacy `/real-estate/*` routes to `/interior-design/*`
Route::group([
    'prefix' => $realEstatePrefix,
    'middleware' => 'auth',
], function () use ($interiorDesignPrefix): void {
    Route::get('/', fn () => redirect()->to($interiorDesignPrefix . '/projects'));
    Route::any('{any}', function ($any) use ($interiorDesignPrefix) {
        $queryString = request()->getQueryString();

        return redirect()->to($interiorDesignPrefix . '/' . $any . ($queryString ? '?' . $queryString : ''));
    })->where('any', '.*');
});

