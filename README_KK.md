# Laravel ePay Пакеті

[![Packagist](https://img.shields.io/packagist/v/nawrasbukhari/laravel-epay)](https://packagist.org/packages/nawrasbukhari/laravel-epay)
[![License: MIT](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE)

[English](README.md) | [Русский](README_RU.md) | [Қазақша](README_KK.md)

Laravel-де Halyk Bank ePay ([epayment.kz](https://epayment.kz)) арқылы төлем қабылдау. Әрбір төлем хабарламасы алдымен банкте тексеріледі, содан кейін ғана қосымшаңызға жетеді.

> **1-нұсқаны қолданасыз ба?** Қазір жаңартыңыз. 1-нұсқа хабарламаларды тексерусіз қабылдаған, сондықтан кез келген адам тапсырысты төленген деп белгілей алатын. [1.x нұсқасынан жаңарту](#1x-нұсқасынан-жаңарту) бөлімін қараңыз.

## Мүмкіндіктер

- **Тексерілген төлемдер**: хабарлама тек қай шотты тексеру керегін айтады; статус пен сома банктен келеді
- **Төлем сілтемелері** банктің Invoice Link API арқылы
- **Төлем батырмасы**: банктің төлем виджетін ашатын Blade компоненті
- **Laravel оқиғалары**: төленген, сәтсіз, күтудегі және қайтарылған төлемдер үшін
- **Тест және өндірістік** орталар, токендер кэштеледі

## Талаптар

- PHP ^8.1
- Laravel 10, 11, 12, 13
- Composer

## Орнату

### 1-қадам: Composer арқылы орнату

```bash
composer require nawrasbukhari/laravel-epay
```

### 2-қадам: Конфигурацияны жариялау

```bash
php artisan vendor:publish --tag=epay-config
```

### 3-қадам: Орта айнымалыларын баптау

`.env` файлына қосыңыз:

```env
# Орта (test немесе prod)
EPAY_ENV=test

# OAuth2 деректері
EPAY_CLIENT_ID=your_client_id
EPAY_CLIENT_SECRET=your_client_secret
EPAY_TERMINAL_ID=your_terminal_id

# Төлем сілтемесін жасау API үшін
EPAY_SHOP_ID=your_shop_id
EPAY_USERNAME=your_username
EPAY_PASSWORD=your_password

# Колбэк URL'дері (міндетті емес, әдепкі мәндер бар)
EPAY_CALLBACK_URL=/epay/callback
EPAY_SUCCESS_URL=/epay/success
EPAY_FAILURE_URL=/epay/failure
```

### 4-қадам: Миграцияларды жариялау (міндетті емес)

Егер сіз есептерді деректер базасында сақтағыңыз келсе:

```bash
php artisan vendor:publish --tag=epay-migrations
php artisan migrate
```

## Жылдам бастау

### Төлем сілтемесін жасау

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
    description: 'Тапсырыс төлемі',
    recipientContact: 'customer@example.com',
    recipientContactSms: '+77771234567',
    currency: Currency::KZT,
    language: Language::KAZAKH,
);

$invoice = $paymentService->createInvoiceLink($request);

// Пайдаланушыны төлем URL'іне бағыттау
return redirect($invoice['invoice_url']);
```

### Blade компонентін пайдалану

```blade
<x-epay-button 
    :amount="1000" 
    :orderId="'123456789012'"
    description="Тапсырыс төлемі"
    currency="KZT"
    language="kaz"
/>
```

Скриптті бір рет `php artisan vendor:publish --tag=epay-assets` командасымен жариялап, шаблоныңызда `</body>` алдына `@stack('scripts')` қосыңыз.

### Төлем колбэктерін өңдеу

Оқиғаны тыңдап, оны өз тапсырысыңызбен салыстырыңыз. Соманы тексеру міндетті: төлем батырмасы сатып алушының браузерінде жұмыс істейді, сондықтан ол төлемге дейін соманы өзгерте алады.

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

Банк бір хабарламаны бірнеше рет жібере алады, сондықтан оны қайта өңдеу зиян келтірмеуі керек.

Банкке қосылу мүмкін болмаса, оқиға жіберілмейді, ал колбэк `503` деп жауап береді. Сенімділік үшін төленбеген тапсырыстарды жоспарланған тапсырмада `checkTransactionStatus()` арқылы тексеріңіз.

## API Анықтамасы

### Сервистер

#### PaymentService

```php
use NawrasBukhari\Epay\Services\PaymentService;

$paymentService = app(PaymentService::class);

// Төлем сілтемесін жасау
$invoice = $paymentService->createInvoiceLink($invoiceRequest);

// Есеп статусын тексеру
$status = $paymentService->checkInvoiceLinkStatus('invoice-id');

// Транзакция статусын тексеру
$transaction = $paymentService->checkTransactionStatus('invoice-id');
$normalizedStatus = $paymentService->normalizeStatus($transaction['transaction'] ?? []);

// Төлем сілтемесін деактивациялау
$paymentService->deactivateInvoiceLink('invoice-link-id');

// Виджет токенін алу
$token = $paymentService->getWidgetToken($widgetRequest);
```

#### TokenService

```php
use NawrasBukhari\Epay\Services\TokenService;

$tokenService = app(TokenService::class);

// OAuth2 токенін алу (автоматты кештеледі)
$token = $tokenService->getToken();

// Пароль токенін алу (есеп статусын тексеру үшін)
$passwordToken = $tokenService->getPasswordToken();

// Кештелген токендерді тазалау
$tokenService->clearToken();
$tokenService->clearPasswordToken();
```

### Enum'дар

Пакет тип қауіпсіздігі үшін PHP 8.1+ enum'дарын пайдаланады:

```php
use NawrasBukhari\Epay\Enums\PaymentStatus;
use NawrasBukhari\Epay\Enums\Currency;
use NawrasBukhari\Epay\Enums\Language;
use NawrasBukhari\Epay\Enums\Environment;
use NawrasBukhari\Epay\Enums\ResultCode;

// Төлем статусы
$status = PaymentStatus::PAID;
$status->isSuccessful(); // true
$status->isFailed(); // false

// Валюта
$currency = Currency::KZT;

// Тіл
$language = Language::KAZAKH;
$language->toWidgetFormat(); // 'KAZ'
$language->getDisplayName(); // 'Kazakh'

// Орта
$env = Environment::fromString('prod');
$env->isProduction(); // true

// Нәтиже коды
$code = ResultCode::fromString('100');
$code->isSuccess(); // true
$code->getMessage(); // 'Success'
```

### DTO

#### InvoiceRequest

```php
use NawrasBukhari\Epay\DTOs\InvoiceRequest;
use NawrasBukhari\Epay\Enums\Currency;
use NawrasBukhari\Epay\Enums\Language;

$request = new InvoiceRequest(
    invoiceId: '123456789012',        // Міндетті: 6-15 сан
    amount: 1000.00,                   // Міндетті: float
    accountId: 'user-123',             // Міндетті: string
    description: 'Тапсырыс төлемі',      // Міндетті: макс 125 таңба
    recipientContact: 'user@example.com', // Міндетті: email
    recipientContactSms: '+77771234567',   // Міндетті: +7XXXXXXXXXX форматы
    notifierContactSms: '+77771234568',    // Міндетті емес
    currency: Currency::KZT,          // Міндетті емес: әдепкі KZT
    language: Language::KAZAKH,       // Міндетті емес: әдепкі KAZAKH
    expirePeriod: '2d',                // Міндетті емес: әдепкі '2d'
    postLink: 'https://...',           // Міндетті емес: колбэк URL
    failurePostLink: 'https://...',    // Міндетті емес: қате колбэгі
    backLink: 'https://...',           // Міндетті емес: сәтті редирект
    failureBackLink: 'https://...',    // Міндетті емес: қате редиректы
);
```

#### WidgetRequest

```php
use NawrasBukhari\Epay\DTOs\WidgetRequest;
use NawrasBukhari\Epay\Enums\Currency;
use NawrasBukhari\Epay\Enums\Language;

$request = new WidgetRequest(
    invoiceId: '123456789012',        // Міндетті: 6-15 сан
    amount: 1000.00,                   // Міндетті: float
    terminal: 'terminal-id',          // Міндетті: string
    invoiceIdAlt: 'alt-123',          // Міндетті емес
    backLink: 'https://...',          // Міндетті емес
    failureBackLink: 'https://...',   // Міндетті емес
    postLink: 'https://...',          // Міндетті емес
    failurePostLink: 'https://...',    // Міндетті емес
    language: Language::KAZAKH,      // Міндетті емес: әдепкі KAZAKH
    description: 'Тапсырыс төлемі',     // Міндетті емес
    accountId: 'user-123',           // Міндетті емес
    currency: Currency::KZT,          // Міндетті емес: әдепкі KZT
    name: 'Асан Асанов',                 // Міндетті емес
    data: '{"custom": "data"}',      // Міндетті емес: JSON жолы
);
```

## Маршруттар

Әрқашан қолжетімді:

- `POST /epay/callback`: банктен келетін хабарламалар
- `GET /epay/success` және `GET /epay/failure`: сатып алушыға арналған беттер. Олар төлемді растамайды.
- `POST /epay/api/widget/config`: төлем батырмасы қолданады

Бұл маршруттар шот жасайды және сатып алушылардың аты-жөнін, телефонын, email-ін қайтарады, сондықтан олар `config/epay.php` файлында кімге рұқсат екенін көрсеткеннен кейін ғана пайда болады:

- `POST /epay/api/invoice`
- `GET /epay/api/invoice/status`
- `GET /epay/api/transaction/status`

```php
'api_middleware' => ['web', 'auth', 'can:manage-payments'],
```

## Оқиғалар

| Оқиға | Банк не дейді |
| --- | --- |
| `EpayPaymentSucceeded` | `CHARGE`: ақша алынды |
| `EpayPaymentPending` | `AUTH`: ақша бұғатталған, оны алуды әлі растау керек. Сондай-ақ пакетке белгісіз кез келген статус. |
| `EpayPaymentFailed` | Төлем қабылданбады, болдырылмады немесе жоқ |
| `EpayPaymentRefunded` | `REFUND` |

`$event->paymentData` банк транзакциясын және `invoiceId` өрісін қамтиды.

## Тест деректері

Тестілеу үшін ePayment.kz-дан келесі деректерді пайдаланыңыз:

**Төлемдер:**
- ClientID: `test`
- ClientSecret: `yF587AV9Ms94qN2QShFzVR3vFnWkhjbAK3sG`
- TerminalID: `67e34d63-102f-4bd1-898e-370781d0074d`

**API арқылы төлем сілтемелері:**
- ClientID: `halykfinanceUSD`
- ClientSecret: `U01gQZVL##lJ$NhJ`
- TerminalID: `d9d7978c-d6ee-4ec0-8cda-165251a4bf16`
- Shop ID: `04f25a4b-d2bd-4dd8-b3a7-9390be4774c4`
- Username: `halykfinanceUSD@halykbank.nb`
- Password: `XVp36qar`

**Тест карталары:**
- PAN: `4405639704015096`, Мерзімі: `01/27`, CVC: `321` (ашық)
- PAN: `5522042705066736`, Мерзімі: `01/27`, CVC: `775` (ашық)
- PAN: `377514500004820`, Мерзімі: `01/28`, CVC: `0198` (ашық)

## Тестілеу

```bash
vendor/bin/phpunit
```

Тесттер Laravel 10, 11, 12 және 13 нұсқаларында өтеді. Колбэк тесттері банктің тест жүйесі 2026 жылғы желтоқсанда қайтарған жауаптар үлгісін қолданады.

## 1.x нұсқасынан жаңарту

1. `EpayPaymentSucceeded` тыңдаушысында соманы [Төлем колбэктерін өңдеу](#төлем-колбэктерін-өңдеу) бөлімінде көрсетілгендей салыстырыңыз.
2. `paymentData` енді банк транзакциясын қамтиды. `invoiceId`, `amount`, `currency`, `cardMask`, `reference` және `reasonCode` атаулары өзгерген жоқ. `code` өрісі жоқ, ал `cardId` енді `cardID` деп аталады.
3. `config/epay.php` файлын жариялаған болсаңыз, жаңа `test_base` және `test_api_base` мекенжайларын көшіріңіз. Ескі тест кіру мекенжайы енді жұмыс істемейді. Өндірістік мекенжайлар өзгерген жоқ.
4. Шот немесе статус маршруттарын қолдансаңыз, `api_middleware` мәнін орнатыңыз.
5. Скриптті жариялаған болсаңыз, қайта жариялаңыз: `php artisan vendor:publish --tag=epay-assets --force`.
6. 1-нұсқа тапсырыстарды төленген деп белгілеген болса, оларды банк үзіндісімен салыстырыңыз.

## Құжаттама

- [ePay құжаттамасы](https://epayment.kz/docs)

## Лицензия

MIT License - мәліметтер үшін [LICENSE](LICENSE) файлын қараңыз.

## Қолдау

- [Мәселе туралы хабарлау](https://github.com/NawrasBukhari/laravel-epay/issues)
- Осалдықтар туралы ашық хабарлама жасамай, nawras@nbukhari.dev мекенжайына жазыңыз
- Авторы: [Nawras Al Bukhari](https://nbukhari.dev)

## Үлес қосу

Pull request жіберуге болады. Тест қосып, `vendor/bin/phpunit` өтетініне көз жеткізіңіз.

## Өзгерістер тарихы

[CHANGELOG.md](CHANGELOG.md) қараңыз.
