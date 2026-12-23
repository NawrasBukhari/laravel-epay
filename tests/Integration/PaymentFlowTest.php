<?php

declare(strict_types=1);

namespace NawrasBukhari\Epay\Tests\Integration;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use NawrasBukhari\Epay\DTOs\InvoiceRequest;
use NawrasBukhari\Epay\Enums\Currency;
use NawrasBukhari\Epay\Enums\Language;
use NawrasBukhari\Epay\Enums\PaymentStatus;
use NawrasBukhari\Epay\Events\EpayPaymentSucceeded;
use NawrasBukhari\Epay\Services\PaymentService;
use NawrasBukhari\Epay\Services\TokenService;
use NawrasBukhari\Epay\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class PaymentFlowTest extends TestCase
{
    #[Test]
    public function it_can_complete_full_payment_flow()
    {
        // Step 1: Get token
        Http::fake([
            'test-epay-oauth.epayment.kz/*' => Http::response([
                'access_token' => 'test-token',
                'expires_in' => 7200,
                'token_type' => 'Bearer',
            ], 200),
        ]);

        $tokenService = new TokenService();
        $token = $tokenService->getToken();

        $this->assertArrayHasKey('access_token', $token);

        // Step 2: Create invoice
        Http::fake([
            'test-epay-api.epayment.kz/*' => Http::response([
                'id' => 'invoice-id',
                'invoice_id' => '123456789012',
                'amount' => 1000,
                'invoice_url' => 'https://test-epay-api.epayment.kz/pay/123456',
                'status' => 'ACTIVE',
            ], 200),
        ]);

        $paymentService = new PaymentService($tokenService);
        
        $request = new InvoiceRequest(
            invoiceId: '123456789012',
            amount: 1000.0,
            accountId: 'user-123',
            description: 'Test payment',
            recipientContact: 'test@example.com',
            recipientContactSms: '+77771234567',
            currency: Currency::KZT,
            language: Language::RUSSIAN,
        );

        $invoice = $paymentService->createInvoiceLink($request);

        $this->assertArrayHasKey('invoice_url', $invoice);

        // Step 3: The bank calls back, and confirms the payment when asked
        Event::fake();
        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::fake([
            'test-epay-oauth.epayment.kz/*' => Http::response(['access_token' => 'test-token', 'expires_in' => 7200]),
            'test-epay-api.epayment.kz/*' => Http::response([
                'resultCode' => '100',
                'resultMessage' => 'SUCCESS',
                'transaction' => ['invoiceID' => '123456789012', 'amount' => 1000, 'statusName' => 'CHARGE'],
            ]),
        ]);

        $response = $this->postJson('/epay/callback', [
            'invoiceId' => '123456789012',
            'amount' => 1000,
            'code' => 'ok',
            'reasonCode' => '00',
        ]);

        $response->assertStatus(200);
        Event::assertDispatched(EpayPaymentSucceeded::class);
    }

    #[Test]
    public function it_can_check_payment_status_after_callback()
    {
        Http::fake([
            'test-epay-oauth.epayment.kz/*' => Http::response([
                'access_token' => 'test-token',
                'expires_in' => 7200,
            ], 200),
            'test-epay-api.epayment.kz/*' => Http::response([
                'resultCode' => '100',
                'resultMessage' => 'SUCCESS',
                'transaction' => [
                    'invoiceID' => '123456789012',
                    'statusName' => 'CHARGE',
                    'reasonCode' => '00',
                ],
            ], 200),
        ]);

        $tokenService = new TokenService();
        $paymentService = new PaymentService($tokenService);

        $status = $paymentService->checkTransactionStatus('123456789012');
        $normalized = $paymentService->normalizeStatus($status['transaction'] ?? []);

        $this->assertEquals(PaymentStatus::PAID, $normalized);
    }
}
