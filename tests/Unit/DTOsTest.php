<?php

declare(strict_types=1);

namespace NawrasBukhari\Epay\Tests\Unit;

use NawrasBukhari\Epay\DTOs\InvoiceRequest;
use NawrasBukhari\Epay\DTOs\WidgetRequest;
use NawrasBukhari\Epay\Enums\Currency;
use NawrasBukhari\Epay\Enums\Language;
use NawrasBukhari\Epay\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class DTOsTest extends TestCase
{
    #[Test]
    public function invoice_request_can_be_converted_to_array()
    {
        $request = new InvoiceRequest(
            invoiceId: '123456789012',
            amount: 1000.50,
            accountId: 'user-123',
            description: 'Test payment',
            recipientContact: 'test@example.com',
            recipientContactSms: '+77771234567',
            notifierContactSms: '+77771234568',
            currency: Currency::KZT,
            language: Language::RUSSIAN,
            expirePeriod: '2d',
            postLink: 'https://example.com/callback',
            failurePostLink: 'https://example.com/failure',
            backLink: 'https://example.com/success',
            failureBackLink: 'https://example.com/fail',
        );

        $array = $request->toArray('shop-id-123');

        $this->assertEquals('shop-id-123', $array['shop_id']);
        $this->assertEquals('123456789012', $array['invoice_id']);
        $this->assertEquals(1000.50, $array['amount']);
        $this->assertEquals('user-123', $array['account_id']);
        $this->assertEquals('Test payment', $array['description']);
        $this->assertEquals('test@example.com', $array['recipient_contact']);
        $this->assertEquals('+77771234567', $array['recipient_contact_sms']);
        $this->assertEquals('+77771234568', $array['notifier_contact_sms']);
        $this->assertEquals('KZT', $array['currency']);
        $this->assertEquals('rus', $array['language']);
        $this->assertEquals('2d', $array['expire_period']);
        $this->assertEquals('https://example.com/callback', $array['post_link']);
        $this->assertEquals('https://example.com/failure', $array['failure_post_link']);
        $this->assertEquals('https://example.com/success', $array['back_link']);
        $this->assertEquals('https://example.com/fail', $array['failure_back_link']);
    }

    #[Test]
    public function invoice_request_handles_optional_fields()
    {
        $request = new InvoiceRequest(
            invoiceId: '123456',
            amount: 100.0,
            accountId: 'user-123',
            description: 'Test',
            recipientContact: 'test@example.com',
            recipientContactSms: '+77771234567',
            currency: Currency::KZT,
            language: Language::RUSSIAN,
        );

        $array = $request->toArray('shop-id');

        $this->assertArrayNotHasKey('notifier_contact_sms', $array);
        $this->assertArrayNotHasKey('post_link', $array);
        $this->assertArrayNotHasKey('failure_post_link', $array);
        $this->assertArrayNotHasKey('back_link', $array);
        $this->assertArrayNotHasKey('failure_back_link', $array);
    }

    #[Test]
    public function widget_request_can_be_converted_to_array()
    {
        $auth = [
            'access_token' => 'test-token',
            'expires_in' => 7200,
            'token_type' => 'Bearer',
        ];

        $request = new WidgetRequest(
            invoiceId: '123456789012',
            amount: 1000.50,
            terminal: 'terminal-123',
            invoiceIdAlt: 'alt-123',
            backLink: 'https://example.com/success',
            failureBackLink: 'https://example.com/failure',
            postLink: 'https://example.com/callback',
            failurePostLink: 'https://example.com/fail-callback',
            language: Language::RUSSIAN,
            description: 'Test payment',
            accountId: 'user-123',
            currency: Currency::KZT,
            name: 'John Doe',
            data: '{"custom": "data"}',
        );

        $array = $request->toArray($auth);

        $this->assertEquals('123456789012', $array['invoiceId']);
        $this->assertEquals(1000.50, $array['amount']);
        $this->assertEquals('terminal-123', $array['terminal']);
        $this->assertEquals('alt-123', $array['invoiceIdAlt']);
        $this->assertEquals('https://example.com/success', $array['backLink']);
        $this->assertEquals('https://example.com/failure', $array['failureBackLink']);
        $this->assertEquals('https://example.com/callback', $array['postLink']);
        $this->assertEquals('https://example.com/fail-callback', $array['failurePostLink']);
        $this->assertEquals('RUS', $array['language']);
        $this->assertEquals('Test payment', $array['description']);
        $this->assertEquals('user-123', $array['accountId']);
        $this->assertEquals('KZT', $array['currency']);
        $this->assertEquals('John Doe', $array['name']);
        $this->assertEquals('{"custom": "data"}', $array['data']);
        $this->assertEquals($auth, $array['auth']);
    }

    #[Test]
    public function widget_request_handles_optional_fields()
    {
        $auth = ['access_token' => 'test-token'];

        $request = new WidgetRequest(
            invoiceId: '123456',
            amount: 100.0,
            terminal: 'terminal-123',
            language: Language::RUSSIAN,
            currency: Currency::KZT,
        );

        $array = $request->toArray($auth);

        $this->assertArrayNotHasKey('invoiceIdAlt', $array);
        $this->assertArrayNotHasKey('backLink', $array);
        $this->assertArrayNotHasKey('description', $array);
        $this->assertArrayNotHasKey('accountId', $array);
        $this->assertArrayNotHasKey('name', $array);
        $this->assertArrayNotHasKey('data', $array);
    }
}
