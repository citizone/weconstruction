<?php

use Illuminate\Support\Facades\Route;

// Account authentication (public). throttle:5,1 guards against brute-force and spam.
Route::prefix('auth')->middleware('throttle:5,1')->group(function (): void {
    Route::post('register', 'AuthController@register');
    Route::post('login', 'AuthController@login');
    Route::post('forgot-password', 'AuthController@forgotPassword');
    Route::post('reset-password', 'AuthController@resetPassword');
});

