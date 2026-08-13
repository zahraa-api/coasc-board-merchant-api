<?php

namespace App\Exceptions\Otp;

use Exception;
use Illuminate\Contracts\Debug\ShouldntReport;

class OtpException extends Exception implements ShouldntReport
{
    public function __construct(string $message, public readonly int $statusCode)
    {
        parent::__construct($message);
    }
}
