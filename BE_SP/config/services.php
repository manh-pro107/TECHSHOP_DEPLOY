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

    // -----------------------------------------------------------------------
    // TechShop AI Engine (Python FastAPI + Groq + RAG + Agent)
    // AI_ENGINE_KEY phải khớp với AI_ENGINE_SECRET trong AI_Engine/.env
    // -----------------------------------------------------------------------
    'ai_engine' => [
        'url'  => env('AI_ENGINE_URL'),
        'key'  => env('AI_ENGINE_KEY'),
        'mode' => env('AI_ENGINE_MODE', 'gemini'), // đặt "agent" để bật, "gemini" để tắt ngay
    ],

];


