    <?php

    return [

        /*
        |--------------------------------------------------------------------------
        | Third Party Services
        |--------------------------------------------------------------------------
        |
        | This file is for storing the credentials for third party services such
        | as Stripe, Mailgun, SparkPost and others. This file provides a sane
        | default location for this type of information, allowing packages
        | to have a conventional place to find your various credentials.
        |
        */

        'mailgun' => [
            'domain' => env('MAILGUN_DOMAIN'),
            'secret' => env('MAILGUN_SECRET'),
            'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        ],

        'ses' => [
            'key' => env('SES_KEY'),
            'secret' => env('SES_SECRET'),
            'region' => env('SES_REGION', 'us-east-1'),
        ],

        'sparkpost' => [
            'secret' => env('SPARKPOST_SECRET'),
        ],

        'stripe' => [
            'model' => App\Models\User::class,
            'key' => env('STRIPE_KEY'),
            'secret' => env('STRIPE_SECRET'),
        ],

        'google' => [
            'client_id'     => env('GOOGLE_CLIENT_ID'),
            'client_secret' => env('GOOGLE_CLIENT_SECRET'),
            'redirect'      => env('APP_URL') . '/social-login/google/callback',
        ],

        'whatsapp' => [
            'api_key' => env('WHATSAPP_API_KEY'),
        ],

        'facebook' => [
            'client_id'     => env('FACEBOOK_CLIENT_ID'),
            'client_secret' => env('FACEBOOK_CLIENT_SECRET'),
            'redirect'      => env('APP_URL') . '/social-login/facebook/callback',
        ],

        'twitter' => [
            'client_id'     => env('TWITTER_CLIENT_ID'),
            'client_secret' => env('TWITTER_CLIENT_SECRET'),
            'redirect'      => env('APP_URL') . '/social-login/twitter/callback',
        ],

        'APP_URL' => env('APP_URL'),

        'paytm-wallet' => [
            'env' => env('PAYTM_ENVIRONMENT'),
            'merchant_id' => env('PAYTM_MERCHANT_ID'),
            'merchant_key' => env('PAYTM_MERCHANT_KEY'),
            'merchant_website' => env('PAYTM_MERCHANT_WEBSITE'),
            'channel' => env('PAYTM_CHANNEL'),
            'industry_type' => env('PAYTM_INDUSTRY_TYPE'),
        ],

        'locale' => env('DEFAULT_LANGUAGE', 'en'),
        'FILESYSTEM_DRIVER' => env('FILESYSTEM_DRIVER', 'local'),
        'APP_NAME' => env('APP_NAME', 'Laravel'),
        'MAIL_FROM_ADDRESS' => env('MAIL_FROM_ADDRESS', 'support@youthstore.in'),
        'MAIL_USERNAME' => env('MAIL_USERNAME', 'support@youthstore.in'),
        'MAIL_FROM_NAME' => env('MAIL_FROM_NAME', 'support@iyouthstore.in'),
        'CAPTCHA_KEY' => env('CAPTCHA_KEY', '6Lf0g8YlAAAAAHz1k7r3J4z'),
        'RECAPTCHA_SECRET_KEY' => env('RECAPTCHA_SECRET_KEY', '6Lf0g8YlAAAAAHz1k7r3J4z'),
        'FORCE_HTTPS' => env('FORCE_HTTPS', false),
        'RECAPTCHA_SCORE_THRESHOLD' => env('RECAPTCHA_SCORE_THRESHOLD', 0.5),
    ];
