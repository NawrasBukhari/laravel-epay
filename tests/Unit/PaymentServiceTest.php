<?php

declare(strict_types=1);

namespace NawrasBukhari\Epay\Tests\Unit;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use NawrasBukhari\Epay\DTOs\InvoiceRequest;
use NawrasBukhari\Epay\Enums\Currency;
use NawrasBukhari\Epay\Enums\Language;
use NawrasBukhari\Epay\Enums\PaymentStatus;
use NawrasBukhari\Epay\Exceptions\EpayException;
use NawrasBukhari\Epay\Services\PaymentService;
use NawrasBukhari\Epay\Services\TokenService;
use NawrasBukhari\Epay\Tests\TestCase;
use Mockery;
use PHPUnit\Framework\Attributes\Test;

class PaymentServiceTest extends TestCase
{
    protected PaymentService $paymentService;
    protected TokenService $tokenService;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->tokenService = Mockery::mock(TokenService::class);
        $this->tokenService->shouldReceive('getToken')
            ->andReturn([
                'access_token' => 'test-token',
                'expires_in' => 7200,
            ]);
        
        $this->paymentService = new PaymentService($this->tokenService);
    }

    #[Test]
    public function it_can_create_invoice_link()
    {
        Http::fake([
            'test-epay-api.epayment.kz/*' => Http::response([
                'id' => 'test-invoice-id',
                'invoice_id' => '123456',
                'amount' => 100,
                'invoice_url' => 'https://test-epay-api.epayment.kz/pay/123456',
                'status' => 'ACTIVE',
            ], 200),
        ]);

        $request = new InvoiceRequest(
            invoiceId: '123456',
            amount: 100.0,
            accountId: 'test-account',
            description: 'Test payment',
            recipientContact: 'test@example.com',
            recipientContactSms: '+77771234567',
            currency: Currency::KZT,
            language: Language::RUSSIAN,
        );

        $invoice = $this->paymentService->createInvoiceLink($request);

        $this->assertArrayHasKey('id', $invoice);
        $this->assertEquals('123456', $invoice['invoice_id']);
        $this->assertEquals('ACTIVE', $invoice['status']);
    }

    #[Test]
    public function it_stores_invoice_in_database_when_enabled()
    {
        config(['epay.store_invoices' => true]);
        config(['epay.invoices_table' => 'epay_invoices']);

        $queryBuilder = Mockery::mock();
        $queryBuilder->shouldReceive('insert')
            ->once()
            ->andReturn(true);

        DB::shouldReceive('table')
            ->once()
            ->with('epay_invoices')
            ->andReturn($queryBuilder);

        Http::fake([
            'test-epay-api.epayment.kz/*' => Http::response([
                'id' => 'test-invoice-id',
                'invoice_id' => '123456',
                'amount' => 100,
                'status' => 'ACTIVE',
            ], 200),
        ]);

        $request = new InvoiceRequest(
            invoiceId: '123456',
            amount: 100.0,
            accountId: 'test-account',
            description: 'Test payment',
            recipientContact: 'test@example.com',
            recipientContactSms: '+77771234567',
            currency: Currency::KZT,
            language: Language::RUSSIAN,
        );

        // Built here, because a service keeps the configuration it was created with.
        $service = new PaymentService(new \NawrasBukhari\Epay\Services\TokenService());

        $this->assertSame('123456', $service->createInvoiceLink($request)['invoice_id']);
    }

    #[Test]
    public function it_throws_exception_on_invoice_creation_failure()
    {
        Http::fake([
            'test-epay-api.epayment.kz/*' => Http::response([
                'error' => 'Invalid request',
            ], 400),
        ]);

        $request = new InvoiceRequest(
            invoiceId: '123456',
            amount: 100.0,
            accountId: 'test-account',
            description: 'Test payment',
            recipientContact: 'test@example.com',
            recipientContactSms: '+77771234567',
            currency: Currency::KZT,
            language: Language::RUSSIAN,
        );

        $this->expectException(EpayException::class);
        $this->paymentService->createInvoiceLink($request);
    }

    #[Test]
    public function it_can_check_invoice_link_status()
    {
        $this->tokenService->shouldReceive('getPasswordToken')
            ->once()
            ->andReturn([
                'access_token' => 'password-token',
                'expires_in' => 900,
            ]);

        Http::fake([
            'test-epay-api.epayment.kz/*' => Http::response([
                'TotalCount' => 1,
                'Records' => [[
                    'id' => 'invoice-link-id',
                    'invoice_id' => '123456',
                    'status' => 'CHARGED',
                    'amount' => 100,
                ]],
            ], 200),
        ]);

        $status = $this->paymentService->checkInvoiceLinkStatus('123456');

        $this->assertEquals('123456', $status['invoice_id']);
        $this->assertEquals('CHARGED', $status['status']);
    }

    #[Test]
    public function it_throws_exception_when_invoice_not_found()
    {
        $this->tokenService->shouldReceive('getPasswordToken')
            ->once()
            ->andReturn([
                'access_token' => 'password-token',
                'expires_in' => 900,
            ]);

        Http::fake([
            'test-epay-api.epayment.kz/*' => Http::response([
                'TotalCount' => 0,
                'Records' => [],
            ], 200),
        ]);

        $this->expectException(EpayException::class);
        $this->expectExceptionMessage('Invoice not found');
        $this->paymentService->checkInvoiceLinkStatus('123456');
    }

    #[Test]
    public function it_can_deactivate_invoice_link()
    {
        $this->tokenService->shouldReceive('getPasswordToken')
            ->once()
            ->andReturn([
                'access_token' => 'password-token',
                'expires_in' => 900,
            ]);

        Http::fake([
            'test-epay-api.epayment.kz/*' => Http::response([], 200),
        ]);

        $result = $this->paymentService->deactivateInvoiceLink('invoice-link-id');

        $this->assertTrue($result);
    }

    #[Test]
    public function it_can_get_widget_token()
    {
        // Create a new token service mock for this test
        $tokenServiceMock = Mockery::mock(TokenService::class);
        $tokenServiceMock->shouldReceive('getToken')
            ->with(Mockery::on(function ($arg) {
                return isset($arg['invoiceID']) && 
                       isset($arg['amount']) && 
                       isset($arg['terminal']) &&
                       isset($arg['secret_hash']);
            }))
            ->andReturn([
                'access_token' => 'widget-token',
                'expires_in' => 7200,
            ]);

        $paymentService = new PaymentService($tokenServiceMock);

        $request = new \NawrasBukhari\Epay\DTOs\WidgetRequest(
            invoiceId: '123456',
            amount: 100.0,
            terminal: 'test-terminal',
        );

        $token = $paymentService->getWidgetToken($request);

        $this->assertEquals('widget-token', $token['access_token']);
    }

    #[Test]
    public function it_can_check_transaction_status()
    {
        $this->tokenService->shouldReceive('getToken')
            ->with(Mockery::on(function ($arg) {
                return isset($arg['terminal']);
            }))
            ->andReturn([
                'access_token' => 'test-token',
                'expires_in' => 7200,
            ]);

        Http::fake([
            'test-epay-api.epayment.kz/*' => Http::response([
                'resultCode' => '100',
                'resultMessage' => 'SUCCESS',
                'transaction' => [
                    'id' => 'test-transaction-id',
                    'invoiceID' => '123456',
                    'amount' => 100,
                    'statusName' => 'CHARGED',
                    'reasonCode' => '00',
                ],
            ], 200),
        ]);

        $status = $this->paymentService->checkTransactionStatus('123456');

        $this->assertArrayHasKey('resultCode', $status);
        $this->assertEquals('100', $status['resultCode']);
        $this->assertArrayHasKey('transaction', $status);
    }

    #[Test]
    public function it_throws_exception_on_transaction_status_error()
    {
        $this->tokenService->shouldReceive('getToken')
            ->andReturn([
                'access_token' => 'test-token',
                'expires_in' => 7200,
            ]);

        Http::fake([
            'test-epay-api.epayment.kz/*' => Http::response([
                'resultCode' => '101',
                'resultMessage' => 'REJECT',
            ], 200),
        ]);

        $this->expectException(EpayException::class);
        $this->paymentService->checkTransactionStatus('123456');
    }

    #[Test]
    public function it_normalizes_payment_status()
    {
        // What the bank really sends for a completed payment
        $status1 = $this->paymentService->normalizeStatus([
            'statusName' => 'CHARGE',
        ]);
        $this->assertEquals(PaymentStatus::PAID, $status1);

        // Test PAID status
        $status2 = $this->paymentService->normalizeStatus([
            'status' => 'PAID',
        ]);
        $this->assertEquals(PaymentStatus::PAID, $status2);

        // Test FAILED status
        $status3 = $this->paymentService->normalizeStatus([
            'status' => 'FAILED',
        ]);
        $this->assertEquals(PaymentStatus::FAILED, $status3);

        // Test REFUND status
        $status4 = $this->paymentService->normalizeStatus([
            'statusName' => 'REFUND',
        ]);
        $this->assertEquals(PaymentStatus::REFUNDED, $status4);

        // reasonCode alone proves nothing
        $status5 = $this->paymentService->normalizeStatus([
            'reasonCode' => '00',
        ]);
        $this->assertEquals(PaymentStatus::PENDING, $status5);

        // Test CANCELED
        $status6 = $this->paymentService->normalizeStatus([
            'status' => 'CANCELED',
        ]);
        $this->assertEquals(PaymentStatus::CANCELED, $status6);

        // Test default (pending)
        $status7 = $this->paymentService->normalizeStatus([]);
        $this->assertEquals(PaymentStatus::PENDING, $status7);
    }

    #[Test]
    public function it_uses_production_api_url_in_prod_environment()
    {
        $this->app['config']->set('epay.env', 'prod');

        // Recreate services to pick up new config
        $tokenService = new \NawrasBukhari\Epay\Services\TokenService();
        $paymentService = new PaymentService($tokenService);

        Http::fake([
            'epay-oauth.homebank.kz/*' => Http::response([
                'access_token' => 'test-token',
                'expires_in' => 7200,
            ], 200),
            'epay-api.homebank.kz/*' => Http::response([
                'id' => 'prod-invoice-id',
                'invoice_id' => '123456',
                'amount' => 100,
                'status' => 'ACTIVE',
            ], 200),
        ]);

        $request = new InvoiceRequest(
            invoiceId: '123456',
            amount: 100.0,
            accountId: 'test-account',
            description: 'Test payment',
            recipientContact: 'test@example.com',
            recipientContactSms: '+77771234567',
            currency: Currency::KZT,
            language: Language::RUSSIAN,
        );

        $invoice = $paymentService->createInvoiceLink($request);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'epay-api.homebank.kz');
        });
    }
}
