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

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI', env('APP_URL', 'http://127.0.0.1:8000') . '/auth/google/callback'),
    ],

    'sms' => [
        'driver'               => env('SMS_DRIVER', 'log'),
        'sender_id'            => env('SMS_SENDER_ID', 'DIGCLS'),
        'country_code'         => env('SMS_DEFAULT_COUNTRY_CODE', '91'),
        'msg91_auth_key'       => env('MSG91_AUTH_KEY'),
        'msg91_otp_template'   => env('MSG91_OTP_TEMPLATE_ID'),
        'msg91_thanks_template'=> env('MSG91_THANKS_TEMPLATE_ID'),
        'fast2sms_api_key'     => env('FAST2SMS_API_KEY'),
        'twilio_sid'           => env('TWILIO_SID'),
        'twilio_token'         => env('TWILIO_TOKEN'),
        'twilio_from'          => env('TWILIO_FROM'),
        'webhook_url'          => env('SMS_WEBHOOK_URL'),
        'webhook_token'        => env('SMS_WEBHOOK_TOKEN'),
    ],

    'interakt' => [
        'enabled'              => env('INTERAKT_ENABLED', true),
        'api_key'              => env('INTERAKT_API_KEY'),
        'api_url'              => env('INTERAKT_API_URL', 'https://api.interakt.ai/v1/public/message/'),
        'track_user_url'       => env('INTERAKT_TRACK_USER_URL', 'https://api.interakt.ai/v1/public/track/users/'),
        'welcome_template'     => env('INTERAKT_WELCOME_TEMPLATE', 'digital_class_welcome_account'),
        'seller_template'      => env('INTERAKT_SELLER_WELCOME_TEMPLATE', 'digital_class_welcome_account'),
        'language_code'        => env('INTERAKT_LANGUAGE_CODE', 'en'),
        'country_code'         => env('INTERAKT_COUNTRY_CODE', '+91'),
    ],

];
