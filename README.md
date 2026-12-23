# Laravel ePay Package

[![Packagist](https://img.shields.io/packagist/v/nawrasbukhari/laravel-epay)](https://packagist.org/packages/nawrasbukhari/laravel-epay)
[![License: MIT](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE)

[English](README.md) | [Русский](README_RU.md) | [Қазақша](README_KK.md)

Accept payments through Halyk Bank's ePay ([epayment.kz](https://epayment.kz)) in Laravel. Every payment notification is confirmed with the bank before your application hears about it.

> **Using version 1?** Upgrade now. Version 1 accepted payment notifications without checking them, so anyone could mark an order as paid. See [Upgrading from 1.x](#upgrading-from-1x).

## Features

- **Confirmed payments**: a notification only says which invoice to look up; the status and amount come from the bank
- **Payment links** through the bank's Invoice Link API
- **Pay button**: a Blade component that opens the bank's payment widget
- **Laravel events** for paid, failed, pending and refunded payments
- **Test and production** environments, with cached access tokens

## Requirements

- PHP ^8.1
- Laravel 10, 11, 12, 13
- Composer

## Installation

### Step 1: Install via Composer

```bash
composer require nawrasbukhari/laravel-epay
```

### Step 2: Publish Configuration

```bash
php artisan vendor:publish --tag=epay-config
```

### Step 3: Configure Environment Variables

Add to your `.env` file:

```env
# Environment (test or prod)
EPAY_ENV=test

# OAuth2 Credentials
EPAY_CLIENT_ID=your_client_id
EPAY_CLIENT_SECRET=your_client_secret
EPAY_TERMINAL_ID=your_terminal_id

# For Invoice Link API
EPAY_SHOP_ID=your_shop_id
EPAY_USERNAME=your_username
EPAY_PASSWORD=your_password

# Callback URLs (optional, defaults provided)
EPAY_CALLBACK_URL=/epay/callback
EPAY_SUCCESS_URL=/epay/success
EPAY_FAILURE_URL=/epay/failure
```

### Step 4: Publish Migrations (Optional)

If you want to store invoices in the database:

```bash
php artisan vendor:publish --tag=epay-migrations
php artisan migrate
```

## Quick Start

### Create Invoice Link

```php
use NawrasBukhari\Epay\DTOs\InvoiceRequest;
use NawrasBukhari\Epay\Enums\Currency;
use NawrasBukhari\Epay\Enums\Language;
use NawrasBukhari\Epay\Services\PaymentService;

$paymentService = app(PaymentService::class);

$request = new InvoiceRequest(
    invoiceId: '123456789012',
    amount: 1000.00,
    accountId: 'user-123',
    description: 'Order payment',
    recipientContact: 'customer@example.com',
    recipientContactSms: '+77771234567',
    currency: Currency::KZT,
    language: Language::RUSSIAN,
);

$invoice = $paymentService->createInvoiceLink($request);

// Redirect user to payment URL
return redirect($invoice['invoice_url']);
```

### Use Blade Component

```blade
<x-epay-button 
    :amount="1000" 
    :orderId="'123456789012'"
    description="Order payment"
    currency="KZT"
    language="rus"
/>
```

Publish the script once with `php artisan vendor:publish --tag=epay-assets`, and put `@stack('scripts')` before `</body>` in your layout.

### Handle Payment Callbacks

Listen for the event and compare it with your own order. The amount check matters: the pay button runs in the customer's browser, so a customer can change the amount before paying.

```php
use NawrasBukhari\Epay\Events\EpayPaymentSucceeded;

Event::listen(EpayPaymentSucceeded::class, function (EpayPaymentSucceeded $event) {
    $payment = $event->paymentData;

    $order = Order::where('invoice_id', $payment['invoiceId'])
        ->where('status', '!=', 'paid')
        ->first();

    if (! $order || (float) $order->total !== (float) $payment['amount'] || $payment['currency'] !== 'KZT') {
        Log::warning('Payment does not match an open order', ['invoice' => $payment['invoiceId']]);

        return;
    }

    $order->update(['status' => 'paid']);
});
```

The bank can send the same notification more than once, so make sure handling it twice does no harm.

If the bank cannot be reached, no event is sent and the callback answers `503`. To be safe, check orders that stay unpaid with `checkTransactionStatus()` from a scheduled task.

## API Reference

### Services

#### PaymentService

```php
use NawrasBukhari\Epay\Services\PaymentService;

$paymentService = app(PaymentService::class);

// Create invoice link
$invoice = $paymentService->createInvoiceLink($invoiceRequest);

// Check invoice status
$status = $paymentService->checkInvoiceLinkStatus('invoice-id');

// Check transaction status
$transaction = $paymentService->checkTransactionStatus('invoice-id');
$normalizedStatus = $paymentService->normalizeStatus($transaction['transaction'] ?? []);

// Deactivate invoice link
$paymentService->deactivateInvoiceLink('invoice-link-id');

// Get widget token
$token = $paymentService->getWidgetToken($widgetRequest);
```

#### TokenService

```php
use NawrasBukhari\Epay\Services\TokenService;

$tokenService = app(TokenService::class);

// Get OAuth2 token (cached automatically)
$token = $tokenService->getToken();

// Get password token (for invoice status checks)
$passwordToken = $tokenService->getPasswordToken();

// Clear cached tokens
$tokenService->clearToken();
$tokenService->clearPasswordToken();
```

### Enums

The package uses PHP 8.1+ enums for type safety:

```php
use NawrasBukhari\Epay\Enums\PaymentStatus;
use NawrasBukhari\Epay\Enums\Currency;
use NawrasBukhari\Epay\Enums\Language;
use NawrasBukhari\Epay\Enums\Environment;
use NawrasBukhari\Epay\Enums\ResultCode;

// Payment Status
$status = PaymentStatus::PAID;
$status->isSuccessful(); // true
$status->isFailed(); // false

// Currency
$currency = Currency::KZT;

// Language
$language = Language::RUSSIAN;
$language->toWidgetFormat(); // 'RUS'
$language->getDisplayName(); // 'Russian'

// Environment
$env = Environment::fromString('prod');
$env->isProduction(); // true

// Result Code
$code = ResultCode::fromString('100');
$code->isSuccess(); // true
$code->getMessage(); // 'Success'
```

### DTOs

#### InvoiceRequest

```php
use NawrasBukhari\Epay\DTOs\InvoiceRequest;
use NawrasBukhari\Epay\Enums\Currency;
use NawrasBukhari\Epay\Enums\Language;

$request = new InvoiceRequest(
    invoiceId: '123456789012',        // Required: 6-15 digits
    amount: 1000.00,                   // Required: float
    accountId: 'user-123',             // Required: string
    description: 'Order payment',      // Required: max 125 chars
    recipientContact: 'user@example.com', // Required: email
    recipientContactSms: '+77771234567',   // Required: +7XXXXXXXXXX format
    notifierContactSms: '+77771234568',    // Optional
    currency: Currency::KZT,          // Optional: defaults to KZT
    language: Language::RUSSIAN,       // Optional: defaults to RUSSIAN
    expirePeriod: '2d',                // Optional: defaults to '2d'
    postLink: 'https://...',           // Optional: callback URL
    failurePostLink: 'https://...',    // Optional: failure callback
    backLink: 'https://...',           // Optional: success redirect
    failureBackLink: 'https://...',    // Optional: failure redirect
);
```

#### WidgetRequest

```php
use NawrasBukhari\Epay\DTOs\WidgetRequest;
use NawrasBukhari\Epay\Enums\Currency;
use NawrasBukhari\Epay\Enums\Language;

$request = new WidgetRequest(
    invoiceId: '123456789012',        // Required: 6-15 digits
    amount: 1000.00,                   // Required: float
    terminal: 'terminal-id',          // Required: string
    invoiceIdAlt: 'alt-123',          // Optional
    backLink: 'https://...',          // Optional
    failureBackLink: 'https://...',   // Optional
    postLink: 'https://...',          // Optional
    failurePostLink: 'https://...',    // Optional
    language: Language::RUSSIAN,      // Optional: defaults to RUSSIAN
    description: 'Order payment',     // Optional
    accountId: 'user-123',           // Optional
    currency: Currency::KZT,          // Optional: defaults to KZT
    name: 'John Doe',                 // Optional
    data: '{"custom": "data"}',      // Optional: JSON string
);
```

## Routes

Always registered:

- `POST /epay/callback`: notifications from the bank
- `GET /epay/success` and `GET /epay/failure`: pages for the customer. They prove nothing about the payment.
- `POST /epay/api/widget/config`: used by the pay button

These create invoices and return customers' names, phones and emails, so they exist only after you say who may use them in `config/epay.php`:

- `POST /epay/api/invoice`
- `GET /epay/api/invoice/status`
- `GET /epay/api/transaction/status`

```php
'api_middleware' => ['web', 'auth', 'can:manage-payments'],
```

## Events

| Event | When the bank says |
| --- | --- |
| `EpayPaymentSucceeded` | `CHARGE`: the money was taken |
| `EpayPaymentPending` | `AUTH`: the money is held and you still have to capture it. Also any status this package does not know. |
| `EpayPaymentFailed` | The payment was rejected or cancelled, or does not exist |
| `EpayPaymentRefunded` | `REFUND` |

`$event->paymentData` is the bank's transaction, plus `invoiceId`.

## Test Credentials

For testing, use these credentials from ePayment.kz:

**Payments:**
- ClientID: `test`
- ClientSecret: `yF587AV9Ms94qN2QShFzVR3vFnWkhjbAK3sG`
- TerminalID: `67e34d63-102f-4bd1-898e-370781d0074d`

**Payment Link by API:**
- ClientID: `halykfinanceUSD`
- ClientSecret: `U01gQZVL##lJ$NhJ`
- TerminalID: `d9d7978c-d6ee-4ec0-8cda-165251a4bf16`
- Shop ID: `04f25a4b-d2bd-4dd8-b3a7-9390be4774c4`
- Username: `halykfinanceUSD@halykbank.nb`
- Password: `XVp36qar`

**Test Cards:**
- PAN: `4405639704015096`, Expire: `01/27`, CVC: `321` (unlock)
- PAN: `5522042705066736`, Expire: `01/27`, CVC: `775` (unlock)
- PAN: `377514500004820`, Expire: `01/28`, CVC: `0198` (unlock)

## Testing

```bash
vendor/bin/phpunit
```

The tests run on Laravel 10, 11, 12 and 13. The callback tests use answers in the shape the bank's test system returned in December 2026.

## Upgrading from 1.x

1. Compare the amount in your `EpayPaymentSucceeded` listener, as shown in [Handle Payment Callbacks](#handle-payment-callbacks).
2. `paymentData` now holds the bank's transaction. `invoiceId`, `amount`, `currency`, `cardMask`, `reference` and `reasonCode` keep their names. `code` is gone, and `cardId` is now `cardID`.
3. If you published `config/epay.php`, copy the new `test_base` and `test_api_base` addresses. The old test login address no longer works. Production addresses are unchanged.
4. If you use the invoice or status endpoints, set `api_middleware`.
5. If you published the script, publish it again: `php artisan vendor:publish --tag=epay-assets --force`.
6. If any order was marked as paid by version 1, compare it with your bank statement.

## Documentation

- [ePay documentation](https://epayment.kz/en-US/docs)

## License

MIT License - see [LICENSE](LICENSE) file for details.

## Support

- [Report a problem](https://github.com/NawrasBukhari/laravel-epay/issues)
- Security problems: please write to nawras@nbukhari.dev instead of opening an issue
- Made by [Nawras Al Bukhari](https://nbukhari.dev)

## Contributing

Pull requests are welcome. Please include a test and make sure `vendor/bin/phpunit` passes.

## Changelog

See [CHANGELOG.md](CHANGELOG.md).
