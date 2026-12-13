<?php

return [
    'locales' => ['en', 'ar'],
    'default_locale' => env('API_DEFAULT_LOCALE', 'en'),
    'currencies' => ['EGP', 'USD'],
    'default_currency' => env('API_DEFAULT_CURRENCY', 'EGP'),
    'token_expiration_days' => (int) env('API_TOKEN_EXPIRATION_DAYS', 30),
    'shipping' => [
        'EGP' => [
            'fee' => (float) env('SHIPPING_FEE_EGP', 50),
            'free_threshold' => (float) env('FREE_SHIPPING_THRESHOLD_EGP', 1000),
        ],
        'USD' => [
            'fee' => (float) env('SHIPPING_FEE_USD', 5),
            'free_threshold' => (float) env('FREE_SHIPPING_THRESHOLD_USD', 20),
        ],
    ],
];
