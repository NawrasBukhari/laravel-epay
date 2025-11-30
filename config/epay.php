<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Environment
    |--------------------------------------------------------------------------
    |
    | Set to 'test' for testing environment or 'prod' for production.
    |
    */
    'env' => env('EPAY_ENV', 'test'),

    /*
    |--------------------------------------------------------------------------
    | Client Credentials
    |--------------------------------------------------------------------------
    |
    | OAuth2 client credentials for API authentication.
    |
    */
    'client_id' => env('EPAY_CLIENT_ID'),
    'client_secret' => env('EPAY_CLIENT_SECRET'),

    /*
    |--------------------------------------------------------------------------
    | Terminal ID
    |--------------------------------------------------------------------------
    |
    | Terminal identifier for payment processing.
    |
    */
    'terminal_id' => env('EPAY_TERMINAL_ID'),

    /*
    |--------------------------------------------------------------------------
    | Username & Password (for invoice link status check)
    |--------------------------------------------------------------------------
    |
    | Required for checking invoice link status using password grant type.
    |
    */
    'username' => env('EPAY_USERNAME'),
    'password' => env('EPAY_PASSWORD'),

    /*
    |--------------------------------------------------------------------------
    | Shop ID (for invoice link API)
    |--------------------------------------------------------------------------
    |
    | Store ID issued by the system when registering the store.
    |
    */
    'shop_id' => env('EPAY_SHOP_ID'),

    /*
    |--------------------------------------------------------------------------
    | API Base URLs
    |--------------------------------------------------------------------------
    |
    | Base URLs for test and production environments.
    |
    */
    'test_base' => 'https://testoauth.homebank.kz/epay2',
    'prod_base' => 'https://epay-oauth.homebank.kz',
    
    'test_api_base' => 'https://testepay.homebank.kz/api',
    'prod_api_base' => 'https://epay-api.homebank.kz',
    
    'test_widget_js' => 'https://test-epay.epayment.kz/payform/payment-api.js',
    'prod_widget_js' => 'https://epay.epayment.kz/payform/payment-api.js',

    /*
    |--------------------------------------------------------------------------
    | Callback URLs
    |--------------------------------------------------------------------------
    |
    | URLs for handling payment callbacks and redirects.
    |
    */
    'callback_url' => env('EPAY_CALLBACK_URL', '/epay/callback'),
    'success_url' => env('EPAY_SUCCESS_URL', '/epay/success'),
    'failure_url' => env('EPAY_FAILURE_URL', '/epay/failure'),

    /*
    |--------------------------------------------------------------------------
    | Default Settings
    |--------------------------------------------------------------------------
    |
    | Default values for payment processing.
    |
    */
    'default_currency' => env('EPAY_CURRENCY', 'KZT'),
    'default_language' => env('EPAY_LANGUAGE', 'rus'), // rus, kaz, eng
    'default_expire_period' => env('EPAY_EXPIRE_PERIOD', '2d'), // Format: [number]d (days)

    /*
    |--------------------------------------------------------------------------
    | Token Cache Settings
    |--------------------------------------------------------------------------
    |
    | Cache settings for OAuth2 tokens.
    |
    */
    'token_cache_ttl' => env('EPAY_TOKEN_CACHE_TTL', 7000), // seconds (default 7200 - 200 buffer)
    'token_cache_key' => 'epay:oauth2:token',

    /*
    |--------------------------------------------------------------------------
    | Security Settings
    |--------------------------------------------------------------------------
    |
    | Security and validation settings.
    |
    */
    'validate_signature' => env('EPAY_VALIDATE_SIGNATURE', true),
    'rate_limit_callback' => env('EPAY_RATE_LIMIT_CALLBACK', 60), // requests per minute

    /*
    |--------------------------------------------------------------------------
    | Database Settings
    |--------------------------------------------------------------------------
    |
    | Settings for storing invoices in database (optional).
    |
    */
    'store_invoices' => env('EPAY_STORE_INVOICES', false),
    'invoices_table' => 'epay_invoices',

    /*
    |--------------------------------------------------------------------------
    | Debug Settings
    |--------------------------------------------------------------------------
    |
    | Enable debug logging for API requests/responses.
    |
    */
    'debug' => env('EPAY_DEBUG', false),
    'log_requests' => env('EPAY_LOG_REQUESTS', true),
    'log_responses' => env('EPAY_LOG_RESPONSES', true),

    /*
    |--------------------------------------------------------------------------
    | HTTP Client Settings
    |--------------------------------------------------------------------------
    |
    | HTTP client timeout and retry settings.
    |
    */
    'timeout' => env('EPAY_TIMEOUT', 30),
    'retry_times' => env('EPAY_RETRY_TIMES', 3),
    'retry_delay' => env('EPAY_RETRY_DELAY', 100), // milliseconds
];
