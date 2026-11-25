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

    'paystack' => [
        'key' => env('PAYSTACK_PUBLIC_KEY'),
        'secret' => env('PAYSTACK_SECRET_KEY'),
    ],

    /*
     * Versioned REST API (/api/v1). Requests per minute per user and school; 0 disables
     * throttling (use only for controlled load-testing environments).
     */
    'api_v1' => [
        'rate_limit' => (int) env('API_V1_RATE_LIMIT', 120),
    ],

    /*
     * POST /api/v1/auth/token: login attempts per minute per email, IP and school (brute-force
     * protection). 0 disables it, only for controlled load-testing environments.
     */
    'api_token' => [
        'rate_limit' => (int) env('API_TOKEN_RATE_LIMIT', 5),
    ],

];
