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

    'nasa_exoplanet_archive' => [
        'url' => env('NASA_EXOPLANET_ARCHIVE_URL', 'https://exoplanetarchive.ipac.caltech.edu/TAP/sync'),
        'timeout' => (int) env('NASA_EXOPLANET_ARCHIVE_TIMEOUT', 120),
        'connect_timeout' => (int) env('NASA_EXOPLANET_ARCHIVE_CONNECT_TIMEOUT', 10),
        'retries' => (int) env('NASA_EXOPLANET_ARCHIVE_RETRIES', 2),
        'retry_sleep_ms' => (int) env('NASA_EXOPLANET_ARCHIVE_RETRY_SLEEP_MS', 2000),
    ],

];
