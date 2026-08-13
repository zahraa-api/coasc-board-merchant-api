<?php

return [
    'rate_limits' => [
        'api' => [
            'enabled' => env('API_RATE_LIMIT_ENABLED', true),
            'per_minute' => (int) env('API_RATE_LIMIT_PER_MINUTE', 60),
        ],
        'otp_request' => [
            'enabled' => env('OTP_REQUEST_RATE_LIMIT_ENABLED', true),
            'per_minute' => (int) env('OTP_REQUEST_RATE_LIMIT_PER_MINUTE', 5),
        ],
        'otp_verification' => [
            'enabled' => env('OTP_VERIFICATION_RATE_LIMIT_ENABLED', true),
            'per_minute' => (int) env('OTP_VERIFICATION_RATE_LIMIT_PER_MINUTE', 10),
        ],
        'login' => [
            'enabled' => env('LOGIN_RATE_LIMIT_ENABLED', true),
            'per_minute' => (int) env('LOGIN_RATE_LIMIT_PER_MINUTE', 5),
        ],
    ],
];
