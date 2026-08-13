<?php

namespace App\Services\Otp;

use App\Contracts\Otp\OtpSender;
use App\Exceptions\Otp\OtpDeliveryException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class OtpiqService implements OtpSender
{
    public function send(string $phoneNumber, string $otpCode): void
    {
        if (! config('services.otpiq.enabled')) {
            if (config('app.env') === 'production') {
                Log::error('OTPIQ delivery is disabled in production.');

                throw new OtpDeliveryException;
            }

            return;
        }

        $token = config('services.otpiq.token');

        if (! is_string($token) || $token === '') {
            Log::error('OTPIQ delivery is enabled but its token is not configured.');

            throw new OtpDeliveryException;
        }

        try {
            $response = Http::baseUrl((string) config('services.otpiq.base_url'))
                ->withToken($token)
                ->acceptJson()
                ->asJson()
                ->connectTimeout((int) config('services.otpiq.connect_timeout'))
                ->timeout((int) config('services.otpiq.timeout'))
                ->retry(
                    (int) config('services.otpiq.retry_times'),
                    (int) config('services.otpiq.retry_delay_milliseconds'),
                    throw: false,
                )
                ->post('sms', [
                    'phoneNumber' => ltrim($phoneNumber, '+'),
                    'smsType' => 'verification',
                    'verificationCode' => $otpCode,
                    'provider' => config('services.otpiq.provider'),
                ]);
        } catch (ConnectionException $exception) {
            Log::warning('OTPIQ connection failed.', [
                'exception' => $exception::class,
            ]);

            throw new OtpDeliveryException;
        } catch (Throwable $exception) {
            Log::warning('OTPIQ request failed unexpectedly.', [
                'exception' => $exception::class,
            ]);

            throw new OtpDeliveryException;
        }

        if ($response->failed()) {
            Log::warning('OTPIQ rejected an OTP delivery request.', [
                'status' => $response->status(),
            ]);

            throw new OtpDeliveryException;
        }
    }
}
