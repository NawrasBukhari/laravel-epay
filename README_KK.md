# Laravel ePay Пакеті

[![Соңғы нұсқа](https://img.shields.io/badge/нұсқа-1.0.0-blue.svg)](https://packagist.org/packages/nawrasbukhari/laravel-epay)
[![Laravel](https://img.shields.io/badge/Laravel-10.x%20%7C%2011.x%20%7C%2012.x-red.svg)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.1%2B-blue.svg)](https://php.net)
[![Тесттер](https://img.shields.io/badge/тесттер-100%25%20өтеді-brightgreen.svg)](https://github.com/nawrasbukhari/laravel-epay)

Laravel қосымшаларыңызға [ePayment.kz](https://epayment.kz) төлем шлюзіні интеграциялауға арналған кешенді, өндіріске дайын Laravel пакеті. Қатаң типтеу, enum'дар және 100% тест қамтуымен құрылған.

## Мүмкіндіктер

- ✅ **OAuth2 токендерді басқару** - Токендерді автоматты алу, кешке салу және жаңарту
- ✅ **Төлем сілтемесін жасау API** - Толық типтеумен API арқылы төлем сілтемелерін жасау
- ✅ **Төлем виджеты** - Оқиғаларды өңдеумен JavaScript виджет интеграциясы
- ✅ **Транзакция статусы** - Нақты уақытта төлем статусын тексеру
- ✅ **Колбэктерді өңдеу** - Қолтаңба тексеруімен қауіпсіз webhook өңдеу
- ✅ **Laravel оқиғалары** - Төлем колбэктері үшін оқиғаға негізделген архитектура
- ✅ **Blade компоненттері** - Пайдалануға дайын төлем батырмалары
- ✅ **Тип қауіпсіздігі** - Код бойынша қатаң типтеу және PHP 8.1+ enum'дары
- ✅ **Тест және өндіріс орталары** - Орталарды оңай ауыстыру
- ✅ **Кешенді тесттер** - 56+ тестпен 100% қамту
- ✅ **PSR-12 сәйкестігі** - Таза, қолдауға болатын, өндіріске дайын код

## Талаптар

- PHP ^8.1
- Laravel ^10.0 | ^11.0 | ^12.0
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

### Төлем колбэктерін өңдеу

```php
use NawrasBukhari\Epay\Events\EpayPaymentSucceeded;
use NawrasBukhari\Epay\Events\EpayPaymentFailed;

// EventServiceProvider немесе арнайы тыңдаушыда
Event::listen(EpayPaymentSucceeded::class, function ($event) {
    $paymentData = $event->paymentData;
    
    // Тапсырыс статусын жаңарту
    Order::where('invoice_id', $paymentData['invoiceId'])
        ->update(['status' => 'paid']);
    
    // Растау email жіберу
    Mail::to($paymentData['email'] ?? null)
        ->send(new PaymentConfirmation($paymentData));
});

Event::listen(EpayPaymentFailed::class, function ($event) {
    $paymentData = $event->paymentData;
    
    // Қателікті журналға тіркеу
    Log::warning('Төлем өтпеді', $paymentData);
    
    // Пайдаланушыны хабарлау
    // ...
});
```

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

Пакет келесі маршруттарды автоматты түрде тіркейді:

- `POST /epay/callback` - Webhook endpoint (CSRF өшірілген)
- `GET /epay/success` - Сәтті редирект беті
- `GET /epay/failure` - Қате редирект беті
- `POST /epay/api/invoice` - Төлем сілтемесін жасау
- `GET /epay/api/invoice/status` - Есеп статусын тексеру
- `GET /epay/api/transaction/status` - Транзакция статусын тексеру
- `POST /epay/api/widget/config` - Виджет конфигурациясын алу

## Оқиғалар

Пакет келесі Laravel оқиғаларын жібереді:

- `EpayPaymentSucceeded` - Төлем сәтті аяқталды
- `EpayPaymentFailed` - Төлем өтпеді
- `EpayPaymentPending` - Төлем күтуде
- `EpayPaymentRefunded` - Төлем қайтарылды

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

Тест жиынтығын іске қосу:

```bash
vendor/bin/phpunit
```

Пакет маңызды жолдардың 100% қамтуымен 56+ тестті қамтиды.

## Қауіпсіздік

- ✅ Барлық сезімтал деректер журналдарда маскирленген
- ✅ Автоматты мерзімі өткен токендерді кешке салу
- ✅ Колбэктер үшін қолтаңба тексеруі (бапталады)
- ✅ CSRF қорғанысы (колбэк маршруты үшін ғана өшірілген)
- ✅ Барлық endpoint'тарда кіріс деректерін тексеру
- ✅ Тип қауіпсіз enum'дар рұқсат етілмеген мәндерді болдырмайды
- ✅ Сезімтал деректер шифрланбаған түрде сақталмайды

## Құжаттама

- **Толық құжаттама:** [DEVELOPMENT.md](DEVELOPMENT.md) қараңыз
- **ePay ресми құжаттамасы:** https://epayment.kz/en-US/docs
- **Тест нәтижелері:** [tests/TEST_RESULTS.md](tests/TEST_RESULTS.md) қараңыз

## Лицензия

MIT License - мәліметтер үшін [LICENSE](LICENSE) файлын қараңыз.

## Қолдау

- **GitHub Issues:** [Issue жасау](https://github.com/nawrasbukhari/laravel-epay/issues)
- **Құжаттама:** [DEVELOPMENT.md](DEVELOPMENT.md)
- **ePay қолдауы:** https://epayment.kz

## Үлес қосу

Үлес қосу қарсы алынбайды! Келесілерді қамтамасыз етіңіз:

1. Барлық тесттер өтеді (`vendor/bin/phpunit`)
2. Код PSR-12 стандарттарына сәйкес келеді
3. Қатаң типтеу пайдаланылады (`declare(strict_types=1)`)
4. Константалар үшін enum'дар пайдаланылады
5. Барлық жаңа функциялар тесттерді қамтиды

## Өзгерістер тарихы

### 1.0.0 нұсқасы

**Алғашқы шығарылым**

- ✅ ePayment.kz-мен толық интеграция
- ✅ Кешпен OAuth2 токендерді басқару
- ✅ Төлем сілтемелерін жасау API қолдауы
- ✅ Төлем виджеты интеграциясы
- ✅ Транзакция статусын тексеру
- ✅ Оқиғалармен колбэктерді өңдеу
- ✅ Тип қауіпсіз enum'дар (PaymentStatus, Currency, Language, Environment, ResultCode)
- ✅ Код бойынша қатаң типтеу
- ✅ 100% тест қамтуы (56+ тест)
- ✅ Кешенді құжаттама

---

Laravel қауымдастығы үшін ❤️ арқылы жасалған

**Пакет:** `nawrasbukhari/laravel-epay`  
**Нұсқа:** 1.0.0  
**Laravel:** 10.x, 11.x, 12.x  
**PHP:** 8.1+

