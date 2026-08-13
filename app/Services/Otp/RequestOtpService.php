<?php

namespace App\Services\Otp;

use App\Contracts\Otp\OtpSender;
use App\Exceptions\Otp\OtpException;
use App\Models\Merchant;
use App\Models\MerchantOtp;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Hash;

class RequestOtpService
{
    public function __construct(
        private readonly OtpSender $otpSender,
        private readonly Application $application,
    ) {}

    public function request(string $phonePrefix, string $phone): ?string
    {
        $merchant = Merchant::query()
            ->where('phone_prefix', $phonePrefix)
            ->where('phone', $phone)
            ->first();

        if ($merchant?->is_blocked) {
            throw new OtpException('Account is blocked. Please contact support.', 403);
        }

        $otpCode = $this->application->environment('production')
            ? (string) random_int(100000, 999999)
            : '123456';

        $identifier = $phonePrefix.$phone;

        $this->otpSender->send($identifier, $otpCode);

        MerchantOtp::create([
            'identifier' => $identifier,
            'otp_code' => Hash::make($otpCode),
            'action_type' => 'login',
            'attempts_count' => 0,
            'max_attempts' => 5,
            'is_used' => false,
            'expires_at' => now()->addMinutes(3),
        ]);

        return $this->application->environment('production') ? null : $otpCode;
    }
}
