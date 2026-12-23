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
    'test_base' => 'https://test-epay-oauth.epayment.kz',
    'prod_base' => 'https://epay-oauth.homebank.kz',
    
    'test_api_base' => 'https://test-epay-api.epayment.kz',
    'prod_api_base' => 'https://epay-api.homebank.kz',
    
    'test_widget_js' => 'https://test-epay.epayment.kz/payform/payment-api.js',
    'prod_widget_js' => 'https://epay.homebank.kz/payform/payment-api.js',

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
    | Every callback is confirmed with the bank before an event is sent. That cannot
    | be turned off.
    |
    | The invoice and status endpoints under /epay/api return customer data, so they do
    | not exist until you say who may use them, for example:
    | ['web', 'auth', 'can:manage-payments']
    |
    */
    'rate_limit_callback' => env('EPAY_RATE_LIMIT_CALLBACK', 300), // requests per minute, per address
    'api_middleware' => [],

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
    | HTTP client timeout, and how often to ask again when the bank has not recorded a
    | payment yet.
    |
    */
    'timeout' => env('EPAY_TIMEOUT', 30),
    'retry_times' => env('EPAY_RETRY_TIMES', 3),
    'retry_delay' => env('EPAY_RETRY_DELAY', 100), // milliseconds
];
