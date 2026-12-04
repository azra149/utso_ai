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
    // Uygulama ayarları (config:cache açıkken de çalışsın diye .env buradan okunur)
    'uyari_eposta' => filter_var(env('UYARI_EPOSTA', false), FILTER_VALIDATE_BOOLEAN),
    'yonlendirici_anlamsal' => filter_var(env('YONLENDIRICI_ANLAMSAL', true), FILTER_VALIDATE_BOOLEAN),
    'llm_sira'     => env('LLM_SIRA', 'gemini,yedek,ollama'),
    'php_bin'      => env('PHP_BIN'),
    'python_bin'   => env('PYTHON_BIN', 'python'),
    'gemini' => [
        'key'   => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-flash-latest'),
    ],
        'yedek_llm' => [
        'url'   => env('YEDEK_LLM_URL'),
        'key'   => env('YEDEK_LLM_KEY'),
        'model' => env('YEDEK_LLM_MODEL'),
    ],
        'ollama' => [
        'url'       => env('OLLAMA_URL'),
        'model'     => env('OLLAMA_MODEL', 'llama3'),
        'num_ctx'   => env('OLLAMA_NUM_CTX', 8192),
        'max_chars' => env('OLLAMA_MAX_CHARS', 16000),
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

];
