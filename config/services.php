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

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'ms' => [
        'ai' => env('MS_AI', '/ms/ai'),
        'media' => env('MS_MEDIA', '/ms/media'),
        'quiz' => env('MS_QUIZ', '/ms/quiz'),
    ],

    'quiz' => [
        'internal_token' => env('QUIZ_MS_INTERNAL_TOKEN'),
    ],

    'ai' => [
        'internal_token' => env('AI_MS_INTERNAL_TOKEN'),
        'timeout' => (int) env('AI_MS_TIMEOUT', 65),
    ],
];
