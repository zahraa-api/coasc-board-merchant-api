<?php

use App\Models\Merchant;
use App\Models\MerchantOtp;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config()->set('api.rate_limits.otp_request.enabled', false);
    config()->set('api.rate_limits.otp_verification.enabled', false);
});

it('can request otp', function () {
    $response = $this->postJson('/api/v1/auth/request-otp', [
        'phone_prefix' => '+964',
        'phone' => '7701112233',
    ]);

    $response->assertSuccessful()
        ->assertJsonPath('status', true)
        ->assertJsonPath('code', 200)
        ->assertJsonPath('data.dev_otp', '123456');
    $this->assertDatabaseHas('merchant_otps', [
        'identifier' => '+9647701112233',
        'is_used' => 0,
    ]);
});

it('cannot request otp for blocked merchant', function () {
    Merchant::factory()->create([
        'phone_prefix' => '+964',
        'phone' => '7701112233',
        'is_blocked' => true,
    ]);

    $response = $this->postJson('/api/v1/auth/request-otp', [
        'phone_prefix' => '+964',
        'phone' => '7701112233',
    ]);

    $response->assertForbidden()
        ->assertJsonPath('status', false)
        ->assertJsonPath('code', 403)
        ->assertJsonPath('data', null);
});

it('can verify otp and login', function () {
    $otp = '123456';
    MerchantOtp::create([
        'identifier' => '+9647701112233',
        'otp_code' => Hash::make($otp),
        'expires_at' => now()->addMinutes(3),
    ]);

    $response = $this->postJson('/api/v1/auth/verify-otp', [
        'phone_prefix' => '+964',
        'phone' => '7701112233',
        'otp_code' => $otp,
        'latitude' => 33.3,
        'longitude' => 44.4,
    ]);

    $response->assertSuccessful()
        ->assertJsonPath('status', true)
        ->assertJsonStructure(['data' => ['token', 'merchant']]);

    $this->assertDatabaseHas('merchant_login_logs', [
        'identifier' => '+9647701112233',
        'is_success' => 1,
    ]);
});

it('delivers requested OTPs through OTPIQ when enabled', function () {
    config()->set('services.otpiq.enabled', true);
    config()->set('services.otpiq.token', 'test-token');
    config()->set('services.otpiq.base_url', 'https://api.otpiq.test/api');
    config()->set('services.otpiq.retry_times', 1);

    Http::preventStrayRequests();
    Http::fake([
        'api.otpiq.test/api/sms' => Http::response(['smsId' => 'sms-test'], 200),
    ]);

    $this->postJson('/api/v1/auth/request-otp', [
        'phone_prefix' => '+964',
        'phone' => '7701112233',
    ])->assertSuccessful();

    Http::assertSentCount(1);
});

it('does not persist an OTP when OTPIQ rejects delivery', function () {
    config()->set('services.otpiq.enabled', true);
    config()->set('services.otpiq.token', 'test-token');
    config()->set('services.otpiq.base_url', 'https://api.otpiq.test/api');
    config()->set('services.otpiq.retry_times', 1);

    Http::preventStrayRequests();
    Http::fake([
        'api.otpiq.test/api/sms' => Http::response(['message' => 'Rejected'], 503),
    ]);

    $this->postJson('/api/v1/auth/request-otp', [
        'phone_prefix' => '+964',
        'phone' => '7701112233',
    ])->assertStatus(502)
        ->assertJsonPath('status', false)
        ->assertJsonPath('msg', 'Unable to deliver OTP. Please try again later.');

    $this->assertDatabaseCount('merchant_otps', 0);
});

it('increments failed attempts and rejects an invalid OTP', function () {
    $otpRecord = MerchantOtp::create([
        'identifier' => '+9647701112233',
        'otp_code' => Hash::make('123456'),
        'expires_at' => now()->addMinutes(3),
    ]);

    $this->postJson('/api/v1/auth/verify-otp', [
        'phone_prefix' => '+964',
        'phone' => '7701112233',
        'otp_code' => '654321',
    ])->assertBadRequest()
        ->assertJsonPath('status', false)
        ->assertJsonPath('msg', 'Invalid OTP code');

    expect($otpRecord->refresh()->attempts_count)->toBe(1);
});

it('rejects an expired OTP', function () {
    MerchantOtp::create([
        'identifier' => '+9647701112233',
        'otp_code' => Hash::make('123456'),
        'expires_at' => now()->subMinute(),
    ]);

    $this->postJson('/api/v1/auth/verify-otp', [
        'phone_prefix' => '+964',
        'phone' => '7701112233',
        'otp_code' => '123456',
    ])->assertBadRequest()
        ->assertJsonPath('msg', 'Invalid or expired OTP');
});
