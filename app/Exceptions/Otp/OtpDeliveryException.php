<?php

namespace App\Exceptions\Otp;

class OtpDeliveryException extends OtpException
{
    public function __construct()
    {
        parent::__construct('Unable to deliver OTP. Please try again later.', 502);
    }
}
