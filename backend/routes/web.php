<?php

use Botble\Base\Facades\BaseHelper;
use Illuminate\Support\Facades\Route;

// Tắt hoàn toàn frontend Botble - chuyển hướng truy cập web trực tiếp vào Admin Panel
if (! empty(BaseHelper::getAdminPrefix())) {
    Route::get('/', function () {
        return redirect('/' . BaseHelper::getAdminPrefix());
    });
}
