<?php

namespace NawrasBukhari\Epay\Tests\Feature;

use Illuminate\Support\Facades\Http;
use NawrasBukhari\Epay\Services\PaymentService;
use NawrasBukhari\Epay\Services\TokenService;
use NawrasBukhari\Epay\Tests\TestCase;
use Mockery;
use PHPUnit\Framework\Attributes\Test;

class InvoiceControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        
        // Don't mock services for validation tests - let them be resolved normally
        // Only mock when we need to control behavior
    }
    
    protected function mockPaymentService(): void
    {
        $tokenService = Mockery::mock(TokenService::class);
        $tokenService->shouldReceive('getToken')
            ->andReturn(['access_token' => 'test-token', 'expires_in' => 7200]);
        
        $paymentService = Mockery::mock(PaymentService::class);
        
        $this->app->instance(TokenService::class, $tokenService);
        $this->app->instance(PaymentService::class, $paymentService);
    }

    #[Test]
    public function it_can_create_invoice_via_api()
    {
        $this->mockPaymentService();
        $paymentService = $this->app->make(PaymentService::class);
        
        $paymentService->shouldReceive('createInvoiceLink')
            ->once()
            ->andReturn([
                'id' => 'invoice-id',
                'invoice_id' => '123456789012',
                'invoice_url' => 'https://test-epay-api.epayment.kz/pay/123456',
            ]);

        $response = $this->postJson('/epay/api/invoice', [
            'invoice_id' => '123456789012',
            'amount' => 1000,
            'account_id' => 'user-123',
            'description' => 'Test payment',
            'recipient_contact' => 'test@example.com',
            'recipient_contact_sms' => '+77771234567',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);
        $response->assertJsonStructure([
            'success',
            'invoice',
            'payment_url',
        ]);
    }

    #[Test]
    public function it_validates_required_fields()
    {
        $response = $this->postJson('/epay/api/invoice', []);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors([
            'invoice_id',
            'amount',
            'account_id',
            'description',
            'recipient_contact',
            'recipient_contact_sms',
        ]);
    }

    #[Test]
    public function it_validates_invoice_id_format()
    {
        $response = $this->postJson('/epay/api/invoice', [
            'invoice_id' => '123', // Too short
            'amount' => 1000,
            'account_id' => 'user-123',
            'description' => 'Test payment',
            'recipient_contact' => 'test@example.com',
            'recipient_contact_sms' => '+77771234567',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['invoice_id']);
    }

    #[Test]
    public function it_validates_email_format()
    {
        $response = $this->postJson('/epay/api/invoice', [
            'invoice_id' => '123456789012',
            'amount' => 1000,
            'account_id' => 'user-123',
            'description' => 'Test payment',
            'recipient_contact' => 'invalid-email',
            'recipient_contact_sms' => '+77771234567',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['recipient_contact']);
    }

    #[Test]
    public function it_validates_phone_format()
    {
        $response = $this->postJson('/epay/api/invoice', [
            'invoice_id' => '123456789012',
            'amount' => 1000,
            'account_id' => 'user-123',
            'description' => 'Test payment',
            'recipient_contact' => 'test@example.com',
            'recipient_contact_sms' => 'invalid-phone',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['recipient_contact_sms']);
    }

    #[Test]
    public function it_can_check_invoice_status()
    {
        $this->mockPaymentService();
        $paymentService = $this->app->make(PaymentService::class);
        
        $paymentService->shouldReceive('checkInvoiceLinkStatus')
            ->once()
            ->with('123456789012')
            ->andReturn([
                'invoice_id' => '123456789012',
                'status' => 'CHARGED',
            ]);

        $response = $this->getJson('/epay/api/invoice/status?invoice_id=123456789012');

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);
    }

    #[Test]
    public function it_can_check_transaction_status()
    {
        $this->mockPaymentService();
        $paymentService = $this->app->make(PaymentService::class);
        
        $paymentService->shouldReceive('checkTransactionStatus')
            ->once()
            ->with('123456789012')
            ->andReturn([
                'resultCode' => '100',
                'transaction' => [
                    'invoiceID' => '123456789012',
                    'statusName' => 'CHARGED',
                ],
            ]);
        
        $paymentService->shouldReceive('normalizeStatus')
            ->once()
            ->andReturn(\NawrasBukhari\Epay\Enums\PaymentStatus::PAID);

        $response = $this->getJson('/epay/api/transaction/status?invoice_id=123456789012');

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);
        $response->assertJsonStructure([
            'success',
            'status',
            'transaction',
        ]);
    }

    #[Test]
    public function it_handles_service_exceptions()
    {
        $this->mockPaymentService();
        $paymentService = $this->app->make(PaymentService::class);
        
        $paymentService->shouldReceive('createInvoiceLink')
            ->once()
            ->andThrow(new \NawrasBukhari\Epay\Exceptions\EpayException('API Error', 500));

        $response = $this->postJson('/epay/api/invoice', [
            'invoice_id' => '123456789012',
            'amount' => 1000,
            'account_id' => 'user-123',
            'description' => 'Test payment',
            'recipient_contact' => 'test@example.com',
            'recipient_contact_sms' => '+77771234567',
        ]);

        $response->assertStatus(500);
        $response->assertJson(['success' => false]);
    }
}

