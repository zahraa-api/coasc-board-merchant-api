<?php

namespace App\Data\Otp;

use App\Models\Merchant;

class OtpVerificationResult
{
    private function __construct(
        public readonly bool $isSuccessful,
        public readonly int $code,
        public readonly string $message,
        public readonly ?Merchant $merchant = null,
        public readonly ?string $token = null,
        public readonly bool $isNewUser = false,
    ) {}

    public static function success(Merchant $merchant, string $token, bool $isNewUser = false): self
    {
        return new self(true, 200, 'Login successful', $merchant, $token, $isNewUser);
    }

    public static function failure(int $code, string $message): self
    {
        return new self(false, $code, $message);
    }
}
