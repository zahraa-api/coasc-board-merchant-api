<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'otpiq' => [
        'enabled' => env('OTPIQ_ENABLED', false),
        'token' => env('OTPIQ_TOKEN'),
        'base_url' => env('OTPIQ_BASE_URL', 'https://api.otpiq.com/api'),
        'provider' => env('OTPIQ_PROVIDER', 'auto'),
        'connect_timeout' => (int) env('OTPIQ_CONNECT_TIMEOUT', 3),
        'timeout' => (int) env('OTPIQ_TIMEOUT', 8),
        'retry_times' => (int) env('OTPIQ_RETRY_TIMES', 2),
        'retry_delay_milliseconds' => (int) env('OTPIQ_RETRY_DELAY_MILLISECONDS', 200),
    ],

];
