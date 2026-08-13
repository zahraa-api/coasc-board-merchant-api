<?php

namespace App\Contracts\Otp;

interface OtpSender
{
    public function send(string $phoneNumber, string $otpCode): void;
}
