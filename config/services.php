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

    'shopify' => [
        'webhook_secret' => env('SHOPIFY_WEBHOOK_SECRET'),
        'sms_user_id' => env('SHOPIFY_SMS_USER_ID'),
        'payment_link' => env(
            'SHOPIFY_PAYMENT_LINK',
            'https://buy.stripe.com/eVq6oI7x6gpOg9bafm4ZG00'
        ),
        'order_created_sms_template' => "Hi [FIRST_NAME], your payment for Order #[ORDER_NUMBER] of \$[AMOUNT] is pending.\n\n"
            ."To complete your payment:\n\n"
            ."1. Open the secure payment link below.\n"
            ."2. Enter the exact amount of \$[AMOUNT].\n"
            ."3. Choose your preferred payment method, including Card or Cash App, and complete the payment.\n\n"
            ."Payment link:\n"
            ."[PAYMENT_LINK]\n\n"
            .'Thank you for your order!',
    ],

];
