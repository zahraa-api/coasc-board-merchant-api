<?php

use App\Models\Merchant;
use Laravel\Sanctum\Sanctum;

it('limits OTP requests when the limiter is enabled', function () {
    config()->set('api.rate_limits.otp_request.enabled', true);
    config()->set('api.rate_limits.otp_request.per_minute', 1);

    $payload = ['phone_prefix' => '+964', 'phone' => '7701112233'];

    $this->postJson('/api/v1/auth/request-otp', $payload)->assertSuccessful();

    $this->postJson('/api/v1/auth/request-otp', $payload)
        ->assertTooManyRequests()
        ->assertJsonPath('status', false)
        ->assertJsonPath('code', 429)
        ->assertJsonPath('data', null);
});

it('allows OTP requests when the limiter is disabled', function () {
    config()->set('api.rate_limits.otp_request.enabled', false);

    $payload = ['phone_prefix' => '+964', 'phone' => '7701112233'];

    $this->postJson('/api/v1/auth/request-otp', $payload)->assertSuccessful();
    $this->postJson('/api/v1/auth/request-otp', $payload)->assertSuccessful();
});

it('limits authenticated API requests when enabled', function () {
    config()->set('api.rate_limits.api.enabled', true);
    config()->set('api.rate_limits.api.per_minute', 1);

    Sanctum::actingAs(Merchant::factory()->create(), ['*'], 'merchant');

    $this->getJson('/api/v1/profile')->assertSuccessful();
    $this->getJson('/api/v1/profile')->assertTooManyRequests();
});
