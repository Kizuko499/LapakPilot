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

    'gemini' => [
        // Trim spasi/kutip hasil salin tempel .env. Nilai kunci tidak pernah
        // ditampilkan; sesudah mengubah .env lokal jalankan config:clear.
        'key' => trim((string) env('GEMINI_API_KEY', ''), " \t\n\r\0\x0B\"'"),
        'model' => trim((string) env('GEMINI_MODEL', 'gemini-3.5-flash-lite'), " \t\n\r\0\x0B\"'") ?: 'gemini-3.5-flash-lite',
        // Opsional, khusus lokal Windows error SSL 60: path cacert.pem.
        // Kosong berarti pakai curl.cainfo/openssl.cafile php.ini, lalu bawaan sistem.
        'ca_bundle' => trim((string) env('GEMINI_CA_BUNDLE', ''), " \t\n\r\0\x0B\"'"),
        // TTS perempuan Nara. Model dan suara boleh diganti server tanpa
        // mengubah kode, kunci tetap GEMINI_API_KEY yang sama.
        'tts_model' => trim((string) env('GEMINI_TTS_MODEL', 'gemini-3.1-flash-tts-preview'), " \t\n\r\0\x0B\"'") ?: 'gemini-3.1-flash-tts-preview',
        'tts_voice' => trim((string) env('GEMINI_TTS_VOICE', 'Aoede'), " \t\n\r\0\x0B\"'") ?: 'Aoede',
    ],

    // Penanda toko pemilik kredensial sambungan dari env server. Kosong
    // berarti env hanya berlaku bila server hanya punya satu toko; begitu
    // ada toko kedua, env tidak berlaku ke toko mana pun sampai penanda
    // ini diisi id toko pemiliknya. Nilai secret tidak pernah ditampilkan.
    'sambungan_env_store_id' => env('SAMBUNGAN_ENV_STORE_ID'),

    'telegram' => [
        'bot_token' => env('TELEGRAM_BOT_TOKEN'),
        'webhook_secret' => env('TELEGRAM_WEBHOOK_SECRET'),
    ],

    'whatsapp' => [
        'verify_token' => env('WHATSAPP_VERIFY_TOKEN'),
        'access_token' => env('WHATSAPP_ACCESS_TOKEN'),
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
        'app_secret' => env('WHATSAPP_APP_SECRET'),
    ],

    'google_drive' => [
        'client_id' => env('GOOGLE_DRIVE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_DRIVE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_DRIVE_REDIRECT_URI', 'https://lapakpilot.my.id/sambungan/drive/callback'),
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
