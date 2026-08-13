<?php

use App\Helpers\ApiResponse;
use Illuminate\Support\Facades\Route;

// for testing api
Route::get('ping', function () {
    return ApiResponse::sendResponse(200, 'API is operational.', []);
});

Route::prefix('v1')->group(function () {
    require __DIR__.'/api/v1/public.php';
    require __DIR__.'/api/v1/merchant.php';
    require __DIR__.'/api/v1/admin.php';
});



