# Laravel ePay Пакет

[![Последняя версия](https://img.shields.io/badge/версия-1.0.0-blue.svg)](https://packagist.org/packages/nawrasbukhari/laravel-epay)
[![Laravel](https://img.shields.io/badge/Laravel-10.x%20%7C%2011.x%20%7C%2012.x-red.svg)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.1%2B-blue.svg)](https://php.net)
[![Тесты](https://img.shields.io/badge/тесты-100%25%20проходят-brightgreen.svg)](https://github.com/nawrasbukhari/laravel-epay)

Комплексный, готовый к продакшену пакет Laravel для интеграции платежного шлюза [ePayment.kz](https://epayment.kz) в ваши Laravel приложения. Построен со строгой типизацией, enum'ами и 100% покрытием тестами.

## Возможности

- ✅ **Управление OAuth2 токенами** - Автоматическое получение, кеширование и обновление токенов
- ✅ **API для создания ссылок на оплату** - Создание платежных ссылок через API с полной типизацией
- ✅ **Платежный виджет** - Интеграция JavaScript виджета с обработкой событий
- ✅ **Статус транзакции** - Проверка статуса платежа в реальном времени
- ✅ **Обработка колбэков** - Безопасная обработка webhook'ов с проверкой подписи
- ✅ **События Laravel** - Событийная архитектура для платежных колбэков
- ✅ **Blade компоненты** - Готовые к использованию кнопки оплаты
- ✅ **Типобезопасность** - Строгая типизация и enum'ы PHP 8.1+ по всему коду
- ✅ **Тестовое и продакшен окружения** - Легкое переключение окружений
- ✅ **Комплексные тесты** - 100% покрытие тестами с 56+ тестами
- ✅ **Соответствие PSR-12** - Чистый, поддерживаемый, готовый к продакшену код

## Требования

- PHP ^8.1
- Laravel ^10.0 | ^11.0 | ^12.0
- Composer

## Установка

### Шаг 1: Установка через Composer

```bash
composer require nawrasbukhari/laravel-epay
```

### Шаг 2: Публикация конфигурации

```bash
php artisan vendor:publish --tag=epay-config
```

### Шаг 3: Настройка переменных окружения

Добавьте в ваш `.env` файл:

```env
# Окружение (test или prod)
EPAY_ENV=test

# Учетные данные OAuth2
EPAY_CLIENT_ID=your_client_id
EPAY_CLIENT_SECRET=your_client_secret
EPAY_TERMINAL_ID=your_terminal_id

# Для API создания ссылок на оплату
EPAY_SHOP_ID=your_shop_id
EPAY_USERNAME=your_username
EPAY_PASSWORD=your_password

# URL для колбэков (опционально, есть значения по умолчанию)
EPAY_CALLBACK_URL=/epay/callback
EPAY_SUCCESS_URL=/epay/success
EPAY_FAILURE_URL=/epay/failure
```

### Шаг 4: Публикация миграций (опционально)

Если вы хотите хранить счета в базе данных:

```bash
php artisan vendor:publish --tag=epay-migrations
php artisan migrate
```

## Быстрый старт

### Создание ссылки на оплату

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
    description: 'Оплата заказа',
    recipientContact: 'customer@example.com',
    recipientContactSms: '+77771234567',
    currency: Currency::KZT,
    language: Language::RUSSIAN,
);

$invoice = $paymentService->createInvoiceLink($request);

// Перенаправление пользователя на URL оплаты
return redirect($invoice['invoice_url']);
```

### Использование Blade компонента

```blade
<x-epay-button 
    :amount="1000" 
    :orderId="'123456789012'"
    description="Оплата заказа"
    currency="KZT"
    language="rus"
/>
```

### Обработка платежных колбэков

```php
use NawrasBukhari\Epay\Events\EpayPaymentSucceeded;
use NawrasBukhari\Epay\Events\EpayPaymentFailed;

// В вашем EventServiceProvider или выделенном слушателе
Event::listen(EpayPaymentSucceeded::class, function ($event) {
    $paymentData = $event->paymentData;
    
    // Обновление статуса заказа
    Order::where('invoice_id', $paymentData['invoiceId'])
        ->update(['status' => 'paid']);
    
    // Отправка подтверждающего email
    Mail::to($paymentData['email'] ?? null)
        ->send(new PaymentConfirmation($paymentData));
});

Event::listen(EpayPaymentFailed::class, function ($event) {
    $paymentData = $event->paymentData;
    
    // Логирование ошибки
    Log::warning('Платеж не прошел', $paymentData);
    
    // Уведомление пользователя
    // ...
});
```

## Справочник API

### Сервисы

#### PaymentService

```php
use NawrasBukhari\Epay\Services\PaymentService;

$paymentService = app(PaymentService::class);

// Создание ссылки на оплату
$invoice = $paymentService->createInvoiceLink($invoiceRequest);

// Проверка статуса счета
$status = $paymentService->checkInvoiceLinkStatus('invoice-id');

// Проверка статуса транзакции
$transaction = $paymentService->checkTransactionStatus('invoice-id');
$normalizedStatus = $paymentService->normalizeStatus($transaction['transaction'] ?? []);

// Деактивация ссылки на оплату
$paymentService->deactivateInvoiceLink('invoice-link-id');

// Получение токена для виджета
$token = $paymentService->getWidgetToken($widgetRequest);
```

#### TokenService

```php
use NawrasBukhari\Epay\Services\TokenService;

$tokenService = app(TokenService::class);

// Получение OAuth2 токена (автоматически кешируется)
$token = $tokenService->getToken();

// Получение токена пароля (для проверки статуса счетов)
$passwordToken = $tokenService->getPasswordToken();

// Очистка кешированных токенов
$tokenService->clearToken();
$tokenService->clearPasswordToken();
```

### Enum'ы

Пакет использует enum'ы PHP 8.1+ для типобезопасности:

```php
use NawrasBukhari\Epay\Enums\PaymentStatus;
use NawrasBukhari\Epay\Enums\Currency;
use NawrasBukhari\Epay\Enums\Language;
use NawrasBukhari\Epay\Enums\Environment;
use NawrasBukhari\Epay\Enums\ResultCode;

// Статус платежа
$status = PaymentStatus::PAID;
$status->isSuccessful(); // true
$status->isFailed(); // false

// Валюта
$currency = Currency::KZT;

// Язык
$language = Language::RUSSIAN;
$language->toWidgetFormat(); // 'RUS'
$language->getDisplayName(); // 'Russian'

// Окружение
$env = Environment::fromString('prod');
$env->isProduction(); // true

// Код результата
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
    invoiceId: '123456789012',        // Обязательно: 6-15 цифр
    amount: 1000.00,                   // Обязательно: float
    accountId: 'user-123',             // Обязательно: string
    description: 'Оплата заказа',      // Обязательно: макс 125 символов
    recipientContact: 'user@example.com', // Обязательно: email
    recipientContactSms: '+77771234567',   // Обязательно: формат +7XXXXXXXXXX
    notifierContactSms: '+77771234568',    // Опционально
    currency: Currency::KZT,          // Опционально: по умолчанию KZT
    language: Language::RUSSIAN,       // Опционально: по умолчанию RUSSIAN
    expirePeriod: '2d',                // Опционально: по умолчанию '2d'
    postLink: 'https://...',           // Опционально: URL колбэка
    failurePostLink: 'https://...',    // Опционально: колбэк при ошибке
    backLink: 'https://...',           // Опционально: редирект при успехе
    failureBackLink: 'https://...',    // Опционально: редирект при ошибке
);
```

#### WidgetRequest

```php
use NawrasBukhari\Epay\DTOs\WidgetRequest;
use NawrasBukhari\Epay\Enums\Currency;
use NawrasBukhari\Epay\Enums\Language;

$request = new WidgetRequest(
    invoiceId: '123456789012',        // Обязательно: 6-15 цифр
    amount: 1000.00,                   // Обязательно: float
    terminal: 'terminal-id',          // Обязательно: string
    invoiceIdAlt: 'alt-123',          // Опционально
    backLink: 'https://...',          // Опционально
    failureBackLink: 'https://...',   // Опционально
    postLink: 'https://...',          // Опционально
    failurePostLink: 'https://...',    // Опционально
    language: Language::RUSSIAN,      // Опционально: по умолчанию RUSSIAN
    description: 'Оплата заказа',     // Опционально
    accountId: 'user-123',           // Опционально
    currency: Currency::KZT,          // Опционально: по умолчанию KZT
    name: 'Иван Иванов',                 // Опционально
    data: '{"custom": "data"}',      // Опционально: JSON строка
);
```

## Маршруты

Пакет автоматически регистрирует следующие маршруты:

- `POST /epay/callback` - Endpoint для webhook'ов (CSRF отключен)
- `GET /epay/success` - Страница успешного редиректа
- `GET /epay/failure` - Страница редиректа при ошибке
- `POST /epay/api/invoice` - Создание ссылки на оплату
- `GET /epay/api/invoice/status` - Проверка статуса счета
- `GET /epay/api/transaction/status` - Проверка статуса транзакции
- `POST /epay/api/widget/config` - Получение конфигурации виджета

## События

Пакет отправляет следующие события Laravel:

- `EpayPaymentSucceeded` - Платеж успешно завершен
- `EpayPaymentFailed` - Платеж не прошел
- `EpayPaymentPending` - Платеж в ожидании
- `EpayPaymentRefunded` - Платеж был возвращен

## Тестовые учетные данные

Для тестирования используйте эти учетные данные от ePayment.kz:

**Платежи:**
- ClientID: `test`
- ClientSecret: `yF587AV9Ms94qN2QShFzVR3vFnWkhjbAK3sG`
- TerminalID: `67e34d63-102f-4bd1-898e-370781d0074d`

**Ссылки на оплату через API:**
- ClientID: `halykfinanceUSD`
- ClientSecret: `U01gQZVL##lJ$NhJ`
- TerminalID: `d9d7978c-d6ee-4ec0-8cda-165251a4bf16`
- Shop ID: `04f25a4b-d2bd-4dd8-b3a7-9390be4774c4`
- Username: `halykfinanceUSD@halykbank.nb`
- Password: `XVp36qar`

**Тестовые карты:**
- PAN: `4405639704015096`, Срок: `01/27`, CVC: `321` (разблокирована)
- PAN: `5522042705066736`, Срок: `01/27`, CVC: `775` (разблокирована)
- PAN: `377514500004820`, Срок: `01/28`, CVC: `0198` (разблокирована)

## Тестирование

Запуск тестового набора:

```bash
vendor/bin/phpunit
```

Пакет включает 56+ тестов с 100% покрытием критических путей.

## Безопасность

- ✅ Все чувствительные данные маскируются в логах
- ✅ Кеширование токенов с автоматическим истечением
- ✅ Проверка подписи для колбэков (настраивается)
- ✅ Защита от CSRF (отключена только для маршрута колбэка)
- ✅ Валидация входных данных на всех endpoint'ах
- ✅ Типобезопасные enum'ы предотвращают недопустимые значения
- ✅ Чувствительные данные не хранятся в незашифрованном виде

## Документация

- **Полная документация:** См. [DEVELOPMENT.md](DEVELOPMENT.md)
- **Официальная документация ePay:** https://epayment.kz/en-US/docs
- **Результаты тестов:** См. [tests/TEST_RESULTS.md](tests/TEST_RESULTS.md)

## Лицензия

MIT License - см. файл [LICENSE](LICENSE) для деталей.

## Поддержка

- **GitHub Issues:** [Создать issue](https://github.com/nawrasbukhari/laravel-epay/issues)
- **Документация:** [DEVELOPMENT.md](DEVELOPMENT.md)
- **Поддержка ePay:** https://epayment.kz

## Вклад в проект

Вклад приветствуется! Пожалуйста, убедитесь:

1. Все тесты проходят (`vendor/bin/phpunit`)
2. Код соответствует стандартам PSR-12
3. Используется строгая типизация (`declare(strict_types=1)`)
4. Enum'ы используются для констант
5. Все новые функции включают тесты

## История изменений

### Версия 1.0.0

**Первоначальный релиз**

- ✅ Полная интеграция с ePayment.kz
- ✅ Управление OAuth2 токенами с кешированием
- ✅ Поддержка API для создания ссылок на оплату
- ✅ Интеграция платежного виджета
- ✅ Проверка статуса транзакции
- ✅ Обработка колбэков с событиями
- ✅ Типобезопасные enum'ы (PaymentStatus, Currency, Language, Environment, ResultCode)
- ✅ Строгая типизация по всему коду
- ✅ 100% покрытие тестами (56+ тестов)
- ✅ Комплексная документация

---

Сделано с ❤️ для сообщества Laravel

**Пакет:** `nawrasbukhari/laravel-epay`  
**Версия:** 1.0.0  
**Laravel:** 10.x, 11.x, 12.x  
**PHP:** 8.1+

