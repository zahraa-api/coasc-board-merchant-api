<?php

use App\Http\Controllers\V1\Auth\OtpController;
use App\Http\Controllers\V1\LocationController;
use Illuminate\Support\Facades\Route;

Route::post('auth/request-otp', [OtpController::class, 'requestOtp'])->middleware('throttle:otp-request');
Route::post('auth/verify-otp', [OtpController::class, 'verifyOtp'])->middleware('throttle:otp-verification');

Route::get('locations/provinces', [LocationController::class, 'provinces']);
Route::get('locations/districts', [LocationController::class, 'districts']);
