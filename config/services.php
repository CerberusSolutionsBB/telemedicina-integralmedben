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
    'zoug' => [
        'url' => env('ZOUG_URL'),
        'user' => env('ZOUG_USER'),
        'password' => env('ZOUG_PASSWORD'),
    ],

    'devyx' => [
        'url' => env('DEVYX_SMS_URL', 'https://endpoint.devyx.com.br'),
        'token' => env('DEVYX_SMS_TOKEN'),
        'source_addr' => env('DEVYX_SMS_SOURCE_ADDR'),
        'callback_url' => env('DEVYX_SMS_CALLBACK_URL'),
        'callback_level' => env('DEVYX_SMS_CALLBACK_LEVEL'),
    ],

    'qrcode' => [
        'link' => env('LINK_QRCODE'),
    ],

    // Configurações > Versionamento: PRs mergeados do repositório.
    // Sem token (repositório privado), a tela usa o histórico do git local.
    'github' => [
        'token' => env('GITHUB_TOKEN'),
        'repo' => env('GITHUB_REPO', 'CerberusSolutionsBB/telemedicina-integralmedben'),
        'branch' => env('GITHUB_BRANCH', 'main'),
    ],

];
