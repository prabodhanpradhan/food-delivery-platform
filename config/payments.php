<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Default card gateway
    |--------------------------------------------------------------------------
    */
    'driver' => env('PAYMENTS_DRIVER', 'razorpay'),

    'test_mode' => (bool) env('PAYMENTS_TEST_MODE', true),

    'currency' => env('PAYMENTS_CURRENCY', 'INR'),

    'razorpay' => [
        'key' => env('RAZORPAY_KEY', 'rzp_test_mock'),
        'secret' => env('RAZORPAY_SECRET', 'mock_secret'),
        'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET'),
        /*
         | Beeceptor hosted Razorpay sandbox (no KYC / real keys needed):
         | https://razorpay-mock-api.mock.beeceptor.com
         */
        'base_url' => rtrim(env('RAZORPAY_BASE_URL', 'https://api.razorpay.com'), '/'),
        'mock' => (bool) env('RAZORPAY_MOCK', false),
    ],

    'stripe' => [
        'key' => env('STRIPE_KEY'),
        'secret' => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
    ],
];
