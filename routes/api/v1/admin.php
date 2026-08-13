<?php

use App\Http\Controllers\V1\Admin\AdminCompanyController;
use App\Http\Controllers\V1\Admin\AdminMerchantController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->middleware(['auth:admin', 'throttle:api'])->group(function () {
    Route::apiResource('merchants', AdminMerchantController::class);
    Route::get('merchants/{merchant}/login-locations', [AdminMerchantController::class, 'loginLocations']);
    Route::post('merchants/{merchant}/unblock', [AdminMerchantController::class, 'unblock']);

    // Companies
    Route::get('companies', [AdminCompanyController::class, 'index']);
    Route::post('companies/{company}/approve-version', [AdminCompanyController::class, 'approveVersion']);
    Route::get('companies/{company}/version-history', [AdminCompanyController::class, 'versionHistory']);
    Route::delete('companies/{company}', [AdminCompanyController::class, 'destroy']);
});
