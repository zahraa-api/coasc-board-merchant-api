<?php

use App\Http\Controllers\V1\CompanyController;
use App\Http\Controllers\V1\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\V1\Merchant\AttestationRequestController;

Route::middleware(['auth:merchant', 'throttle:api'])->group(function () {
    Route::get('profile', [ProfileController::class, 'show']);
    Route::put('profile', [ProfileController::class, 'update']);
    Route::put('profile/address', [ProfileController::class, 'updateAddress']);

    Route::apiResource('companies', CompanyController::class);
});

Route::middleware(['auth:sanctum'])->group(function () {
    Route::prefix('attestation-requests')->controller(AttestationRequestController::class)->group(function () {
        Route::get('summary', 'summary');
        Route::get('/', 'index');
        Route::get('{attestationRequest}', 'show');
        Route::post('/', 'store');
        Route::put('{attestationRequest}', 'update');
        Route::delete('{attestationRequest}', 'destroy');
    });
});
