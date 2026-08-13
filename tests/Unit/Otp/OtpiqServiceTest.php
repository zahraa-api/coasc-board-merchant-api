<?php

use App\Exceptions\Otp\OtpDeliveryException;
use App\Services\Otp\OtpiqService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    config()->set('services.otpiq', [
        'enabled' => true,
        'token' => 'test-provider-token',
        'base_url' => 'https://api.otpiq.test/api',
        'provider' => 'auto',
        'connect_timeout' => 1,
        'timeout' => 2,
        'retry_times' => 1,
        'retry_delay_milliseconds' => 0,
    ]);

    Http::preventStrayRequests();
});

it('sends a verification code through OTPIQ', function () {
    Http::fake([
        'api.otpiq.test/api/sms' => Http::response(['smsId' => 'sms-test'], 200),
    ]);

    app(OtpiqService::class)->send('+9647701112233', '123456');

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.otpiq.test/api/sms'
        && $request->hasHeader('Authorization', 'Bearer test-provider-token')
        && $request['phoneNumber'] === '9647701112233'
        && $request['smsType'] === 'verification'
        && $request['verificationCode'] === '123456'
        && $request['provider'] === 'auto');
});

it('maps provider rejections to a safe delivery exception', function () {
    Http::fake([
        'api.otpiq.test/api/sms' => Http::response(['message' => 'Rejected'], 401),
    ]);

    expect(fn () => app(OtpiqService::class)->send('+9647701112233', '123456'))
        ->toThrow(OtpDeliveryException::class, 'Unable to deliver OTP. Please try again later.');
});

it('maps provider connection failures to a safe delivery exception', function () {
    Http::fake([
        'api.otpiq.test/api/sms' => Http::failedConnection(),
    ]);

    expect(fn () => app(OtpiqService::class)->send('+9647701112233', '123456'))
        ->toThrow(OtpDeliveryException::class, 'Unable to deliver OTP. Please try again later.');
});

it('fails closed when OTPIQ delivery is disabled in production', function () {
    config()->set('app.env', 'production');
    config()->set('services.otpiq.enabled', false);

    expect(fn () => app(OtpiqService::class)->send('+9647701112233', '123456'))
        ->toThrow(OtpDeliveryException::class, 'Unable to deliver OTP. Please try again later.');

    Http::assertNothingSent();
});

it('does not leak the OTP or provider token into failure logs', function () {
    Log::spy();
    Http::fake([
        'api.otpiq.test/api/sms' => Http::response(['message' => 'Rejected'], 500),
    ]);

    try {
        app(OtpiqService::class)->send('+9647701112233', '123456');
    } catch (OtpDeliveryException) {
        // Expected provider failure.
    }

    Log::shouldHaveReceived('warning')->withArgs(function (string $message, array $context): bool {
        $logEntry = $message.json_encode($context);

        return ! str_contains($logEntry, '123456')
            && ! str_contains($logEntry, 'test-provider-token');
    });
});
