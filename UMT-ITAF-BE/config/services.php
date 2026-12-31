<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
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

    /*
    |--------------------------------------------------------------------------
    | External AI Executive Insight Service (UC-07, FR-AI-01, NFR-08)
    |--------------------------------------------------------------------------
    | Token-safe, fail-fast configuration with daily quota, strict output cap,
    | and automatic fallback to MockAiServiceAdapter on any failure.
    */
    'ai' => [
        'enabled' => (bool) env('AI_ENABLED', false),
        'driver' => (string) env('AI_DRIVER', 'gemini'),
        'url' => (string) env('AI_SERVICE_URL', 'https://generativelanguage.googleapis.com/v1beta'),
        'model' => (string) env('AI_MODEL', 'gemini-flash-lite-latest'),
        'key' => env('AI_SERVICE_API_KEY'),
        'timeout' => (int) env('AI_SERVICE_TIMEOUT', 10),
        'connect_timeout' => (int) env('AI_SERVICE_CONNECT_TIMEOUT', 3),
        'max_output_tokens' => (int) env('AI_MAX_OUTPUT_TOKENS', 300),
        'daily_limit' => (int) env('AI_DAILY_LIMIT', 20),
        'per_user_per_minute' => (int) env('AI_PER_USER_PER_MINUTE', 5),
        'cache_ttl_minutes' => (int) env('AI_CACHE_TTL_MINUTES', 60),
    ],

];
