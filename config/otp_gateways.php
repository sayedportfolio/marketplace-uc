<?php

/**
 * OTP Gateway Configuration
 * 
 * Configure email and SMS gateways for OTP delivery.
 * 
 * Development Mode:
 * - Email and SMS gateways are disabled by default
 * - OTP is logged to storage/logs/laravel.log
 * - Default OTP (123456) is used for testing
 * 
 * Production Mode:
 * - Configure email and SMS gateways with credentials
 * - OTP is sent via configured gateways
 * - Random OTP is generated for each request
 */

return [
    /*
    |--------------------------------------------------------------------------
    | Email Gateway Configuration
    |--------------------------------------------------------------------------
    */
    'email_gateway' => [
        'enabled' => env('EMAIL_GATEWAY_ENABLED', false),
        'provider' => env('EMAIL_GATEWAY_PROVIDER', 'default'), // 'default', 'sendgrid', 'mailgun', etc.
        
        // Default Laravel mail configuration is used
        // Configure in config/mail.php
    ],

    /*
    |--------------------------------------------------------------------------
    | SMS Gateway Configuration
    |--------------------------------------------------------------------------
    |
    | Supported providers: twilio, aws_sns, nexmo, vonage, etc.
    | Configure provider-specific credentials in .env file
    |
    */
    'sms_gateway' => [
        'enabled' => env('SMS_GATEWAY_ENABLED', false),
        'provider' => env('SMS_GATEWAY_PROVIDER', 'twilio'), // 'twilio', 'aws_sns', 'nexmo', etc.

        /*
        |----------------------------------------------------------------------
        | Twilio Configuration
        |----------------------------------------------------------------------
        */
        'twilio' => [
            'account_sid' => env('TWILIO_ACCOUNT_SID'),
            'auth_token' => env('TWILIO_AUTH_TOKEN'),
            'from_number' => env('TWILIO_FROM_NUMBER'),
        ],

        /*
        |----------------------------------------------------------------------
        | AWS SNS Configuration
        |----------------------------------------------------------------------
        */
        'aws_sns' => [
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
        ],

        /*
        |----------------------------------------------------------------------
        | Nexmo/Vonage Configuration
        |----------------------------------------------------------------------
        */
        'nexmo' => [
            'api_key' => env('NEXMO_API_KEY'),
            'api_secret' => env('NEXMO_API_SECRET'),
            'from_number' => env('NEXMO_FROM_NUMBER'),
        ],

        /*
        |----------------------------------------------------------------------
        | Firebase Cloud Messaging (FCM) Configuration
        |----------------------------------------------------------------------
        | For push notifications instead of SMS
        */
        'fcm' => [
            'api_key' => env('FCM_API_KEY'),
            'sender_id' => env('FCM_SENDER_ID'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | OTP Configuration
    |--------------------------------------------------------------------------
    */
    'otp' => [
        'length' => 6,
        'validity_minutes' => 10,
        'max_attempts' => 3,
        'resend_wait_minutes' => 1,
    ],

    /*
    |--------------------------------------------------------------------------
    | Development Mode Settings
    |--------------------------------------------------------------------------
    */
    'development' => [
        'default_otp' => '123456',
        'log_otp' => true,
        'log_channel' => 'single',
    ],
];
