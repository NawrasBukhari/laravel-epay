# Laravel ePay Пакет

[![Packagist](https://img.shields.io/packagist/v/nawrasbukhari/laravel-epay)](https://packagist.org/packages/nawrasbukhari/laravel-epay)
[![License: MIT](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE)

[English](README.md) | [Русский](README_RU.md) | [Қазақша](README_KK.md)

Приём платежей через ePay Halyk Bank ([epayment.kz](https://epayment.kz)) в Laravel. Каждое уведомление о платеже проверяется в банке, и только потом о нём узнаёт ваше приложение.

> **Используете версию 1?** Обновитесь сейчас. Версия 1 принимала уведомления без проверки, поэтому любой мог отметить заказ оплаченным. См. [Обновление с 1.x](#обновление-с-1x).

## Возможности

- **Проверенные платежи**: уведомление лишь указывает, какой счёт проверить; статус и сумма приходят от банка
- **Ссылки на оплату** через Invoice Link API банка
- **Кнопка оплаты**: Blade-компонент, который открывает платёжный виджет банка
- **События Laravel** для оплаченных, неуспешных, ожидающих и возвращённых платежей
- **Тестовая и боевая** среды, токены кэшируются

## Требования

- PHP ^8.1
- Laravel 10, 11, 12, 13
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

Один раз опубликуйте скрипт командой `php artisan vendor:publish --tag=epay-assets` и добавьте `@stack('scripts')` перед `</body>` в вашем шаблоне.

### Обработка платежных колбэков

Слушайте событие и сверяйте его со своим заказом. Проверка суммы обязательна: кнопка оплаты работает в браузере покупателя, и он может изменить сумму до оплаты.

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

Банк может прислать одно и то же уведомление несколько раз, поэтому повторная обработка не должна ничего ломать.

Если банк недоступен, событие не отправляется, а колбэк отвечает `503`. Для надёжности проверяйте неоплаченные заказы через `checkTransactionStatus()` в задаче по расписанию.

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

Доступны всегда:

- `POST /epay/callback`: уведомления от банка
- `GET /epay/success` и `GET /epay/failure`: страницы для покупателя. Они не подтверждают оплату.
- `POST /epay/api/widget/config`: используется кнопкой оплаты

Эти маршруты создают счета и возвращают имена, телефоны и email покупателей, поэтому они появляются только после того, как вы укажете в `config/epay.php`, кому они доступны:

- `POST /epay/api/invoice`
- `GET /epay/api/invoice/status`
- `GET /epay/api/transaction/status`

```php
'api_middleware' => ['web', 'auth', 'can:manage-payments'],
```

## События

| Событие | Что сообщил банк |
| --- | --- |
| `EpayPaymentSucceeded` | `CHARGE`: деньги списаны |
| `EpayPaymentPending` | `AUTH`: деньги заблокированы, списание ещё нужно подтвердить. Также любой неизвестный пакету статус. |
| `EpayPaymentFailed` | Платёж отклонён, отменён или не существует |
| `EpayPaymentRefunded` | `REFUND` |

`$event->paymentData` содержит транзакцию банка и поле `invoiceId`.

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

```bash
vendor/bin/phpunit
```

Тесты проходят на Laravel 10, 11, 12 и 13. Тесты колбэков используют ответы в том виде, в каком их вернула тестовая система банка в декабре 2026 года.

## Обновление с 1.x

1. Сравнивайте сумму в слушателе `EpayPaymentSucceeded`, как показано в разделе [Обработка платежных колбэков](#обработка-платежных-колбэков).
2. `paymentData` теперь содержит транзакцию банка. Поля `invoiceId`, `amount`, `currency`, `cardMask`, `reference` и `reasonCode` сохранили имена. Поля `code` больше нет, а `cardId` теперь называется `cardID`.
3. Если вы публиковали `config/epay.php`, перенесите новые адреса `test_base` и `test_api_base`. Старый тестовый адрес входа больше не работает. Боевые адреса не изменились.
4. Если вы используете маршруты счетов или статусов, задайте `api_middleware`.
5. Если вы публиковали скрипт, опубликуйте его снова: `php artisan vendor:publish --tag=epay-assets --force`.
6. Если версия 1 отмечала заказы оплаченными, сверьте их с банковской выпиской.

## Документация

- [Документация ePay](https://epayment.kz/docs)

## Лицензия

MIT License - см. файл [LICENSE](LICENSE) для деталей.

## Поддержка

- [Сообщить о проблеме](https://github.com/NawrasBukhari/laravel-epay/issues)
- Об уязвимостях пишите на nawras@nbukhari.dev, не создавая публичное обращение
- Автор: [Nawras Al Bukhari](https://nbukhari.dev)

## Вклад в проект

Pull request'ы приветствуются. Добавьте тест и убедитесь, что `vendor/bin/phpunit` проходит.

## История изменений

См. [CHANGELOG.md](CHANGELOG.md).
