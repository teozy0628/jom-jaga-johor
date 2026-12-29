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
        'from' => env('RESEND_FROM', 'Jom Jaga Johor <onboarding@resend.dev>'),
    ],

    'brevo' => [
        'api_key' => env('BREVO_API_KEY'),
    ],

    'mail_webhook' => [
        'url' => env('MAIL_WEBHOOK_URL'),
        'secret' => env('MAIL_WEBHOOK_SECRET', ''),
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

    'google_maps' => [
        'api_key' => env('GOOGLE_MAPS_API_KEY', ''),
    ],

    'ai' => [
        'provider' => env('AI_TRIAGE_PROVIDER', 'auto'), // 'auto', 'gemini', 'openai', 'rules'
        'gemini_api_key' => env('GEMINI_API_KEY'),
        'gemini_model' => env('GEMINI_MODEL', 'gemini-2.5-flash'),
        'openai_api_key' => env('OPENAI_API_KEY'),
        'openai_model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
        'auto_assign_authority' => env('AI_AUTO_ASSIGN_AUTHORITY', true),
    ],

    'expo' => [
        'push_enabled' => env('EXPO_PUSH_ENABLED', true),
        'push_url' => env('EXPO_PUSH_URL', 'https://exp.host/--/api/v2/push/send'),
    ],

    'auth' => [
        'demo_reset_code_fallback' => filter_var(env('AUTH_DEMO_RESET_CODE', true), FILTER_VALIDATE_BOOLEAN),
    ],

];
